<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Security\Akismet;

/**
 * Calls the Akismet REST API. One attempt per call, no retry.
 *
 * The API key travels as the `api_key` POST field and is never logged.
 *
 * @see https://akismet.com/developers/detailed-docs/
 */
class AkismetApiClient
{
    public const KEY_VALID = 'valid';
    public const KEY_INVALID = 'invalid';
    public const KEY_UNREACHABLE = 'unreachable';

    public const VERDICT_SPAM = 'spam';
    public const VERDICT_HAM = 'ham';
    public const VERDICT_ERROR = 'error';
    public const VERDICT_INVALID_KEY = 'invalid_key';

    public const REPORT_TIMEOUT = 5;

    private const API_BASE_URL = 'https://rest.akismet.com/1.1/';
    private const VERIFY_KEY_TIMEOUT = 15;
    private const COMMENT_CHECK_TIMEOUT = 5;
    private const REPORT_ACCEPTED_BODY = 'Thanks for making the web a better place.';

    /**
     * @return string One of the KEY_* constants. KEY_UNREACHABLE means Akismet gave no usable
     *                answer, so the key is neither confirmed nor refused.
     */
    public function verifyKey(string $apiKey): string
    {
        $response = $this->post(
            'verify-key',
            ['api_key' => $apiKey, 'blog' => home_url('/')],
            self::VERIFY_KEY_TIMEOUT
        );

        if ($response === null || $response['status'] >= 500) {
            return self::KEY_UNREACHABLE;
        }

        if ($response['body'] === 'valid') {
            return self::KEY_VALID;
        }

        $this->log('verify-key', 'key was not accepted', $response['debugHelp']);

        return self::KEY_INVALID;
    }

    /**
     * @param array<string, string> $commentFields Check body without `api_key`.
     *
     * @return string One of the VERDICT_* constants. VERDICT_INVALID_KEY means Akismet no longer
     *                accepts the key. VERDICT_ERROR covers a transport failure, an HTTP error and
     *                any other body.
     */
    public function commentCheck(string $apiKey, array $commentFields): string
    {
        $response = $this->post(
            'comment-check',
            ['api_key' => $apiKey] + $commentFields,
            self::COMMENT_CHECK_TIMEOUT
        );

        if ($response === null) {
            return self::VERDICT_ERROR;
        }

        if ($response['status'] === 200 && $response['body'] === 'true') {
            return self::VERDICT_SPAM;
        }

        if ($response['status'] === 200 && $response['body'] === 'false') {
            return self::VERDICT_HAM;
        }

        if ($response['body'] === 'invalid') {
            $this->log('comment-check', 'key was not accepted', $response['debugHelp']);

            return self::VERDICT_INVALID_KEY;
        }

        $this->log(
            'comment-check',
            sprintf('unexpected answer (HTTP %d)', $response['status']),
            $response['debugHelp']
        );

        return self::VERDICT_ERROR;
    }

    /**
     * @param array<string, string> $commentFields The body of the original check, without `api_key`.
     */
    public function submitSpam(string $apiKey, array $commentFields, int $timeout = self::REPORT_TIMEOUT): bool
    {
        return $this->report('submit-spam', $apiKey, $commentFields, $timeout);
    }

    /**
     * @param array<string, string> $commentFields The body of the original check, without `api_key`.
     */
    public function submitHam(string $apiKey, array $commentFields, int $timeout = self::REPORT_TIMEOUT): bool
    {
        return $this->report('submit-ham', $apiKey, $commentFields, $timeout);
    }

    /**
     * @param array<string, string> $commentFields
     */
    private function report(string $endpoint, string $apiKey, array $commentFields, int $timeout): bool
    {
        $response = $this->post($endpoint, ['api_key' => $apiKey] + $commentFields, max(1, $timeout));

        if ($response === null) {
            return false;
        }

        if ($response['status'] === 200 && $response['body'] === self::REPORT_ACCEPTED_BODY) {
            return true;
        }

        $this->log(
            $endpoint,
            sprintf('report was not accepted (HTTP %d)', $response['status']),
            $response['debugHelp']
        );

        return false;
    }

    /**
     * @param array<string, string> $body
     *
     * @return array{status: int, body: string, debugHelp: string}|null Null on a transport failure.
     */
    private function post(string $endpoint, array $body, int $timeout): ?array
    {
        $response = wp_remote_post(self::API_BASE_URL . $endpoint, [
            'timeout'    => $timeout,
            'user-agent' => sprintf('WordPress/%s | IvyForms/%s', get_bloginfo('version'), IVYFORMS_VERSION),
            'body'       => $body,
        ]);

        if (is_wp_error($response)) {
            $this->log($endpoint, 'request failed: ' . $response->get_error_message(), '');

            return null;
        }

        return [
            'status'    => (int) wp_remote_retrieve_response_code($response),
            'body'      => trim((string) wp_remote_retrieve_body($response)),
            'debugHelp' => (string) wp_remote_retrieve_header($response, 'x-akismet-debug-help'),
        ];
    }

    private function log(string $endpoint, string $problem, string $debugHelp): void
    {
        $message = sprintf('[IvyForms] Akismet %s: %s', $endpoint, $problem);
        if ($debugHelp !== '') {
            $message .= ' (' . $debugHelp . ')';
        }

        error_log($message);
    }
}
