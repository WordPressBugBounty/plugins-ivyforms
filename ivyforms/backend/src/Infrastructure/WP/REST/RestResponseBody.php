<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Infrastructure\WP\REST;

use WP_REST_Request;
use WP_REST_Response;

/**
 * Writes a non-JSON body for a REST response.
 *
 * rest_pre_serve_request runs after WordPress sends the response status and
 * headers. The filter writes the body and reports the request as served, so
 * WordPress skips JSON encoding and ends the request itself.
 */
final class RestResponseBody
{
    public static function file(WP_REST_Response $response, string $path): void
    {
        self::serve($response, static function () use ($path): void {
            self::discardOutputBuffers();

            readfile($path);
        });
    }

    /**
     * Write a body that is already in memory (a generated document). The caller sets
     * the content type.
     */
    public static function content(WP_REST_Response $response, string $content): void
    {
        self::serve($response, static function () use ($content): void {
            self::discardOutputBuffers();

            echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        });
    }

    /**
     * Write a complete HTML document (already escaped by the caller).
     */
    public static function html(WP_REST_Response $response, string $html): void
    {
        $response->header('Content-Type', 'text/html; charset=' . get_option('blog_charset'));
        $response->header('X-Content-Type-Options', 'nosniff');

        self::serve($response, static function () use ($html): void {
            self::discardOutputBuffers();

            echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        });
    }

    public static function message(WP_REST_Response $response, string $message): void
    {
        $response->header('Content-Type', 'text/html; charset=' . get_option('blog_charset'));
        $response->header('X-Content-Type-Options', 'nosniff');

        self::serve($response, static function () use ($message): void {
            echo esc_html($message);
        });
    }

    /**
     * `Content-Disposition` value for a served file: a quoted ASCII-safe `filename` and the
     * UTF-8 `filename*`, with control characters and quotes removed from both.
     *
     * @param string $disposition `attachment` or `inline`
     */
    public static function contentDisposition(string $disposition, string $fileName): string
    {
        $fileName = self::withoutControlCharacters($fileName);
        if ($fileName === '') {
            $fileName = 'file';
        }

        $fallback = self::withoutControlCharacters(str_replace(['"', '\'', '\\'], '', $fileName));
        if ($fallback === '' || $fallback === '.' || $fallback === '..') {
            $fallback = 'file';
        }

        return $disposition . '; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($fileName);
    }

    private static function withoutControlCharacters(string $value): string
    {
        $stripped = preg_replace('/[\x00-\x1F\x7F]/', '', $value);

        return is_string($stripped) ? $stripped : '';
    }

    /**
     * Ends the open output buffers so the body is sent as it is. Stops at a buffer
     * that cannot be removed (another plugin's), instead of trying it forever.
     */
    private static function discardOutputBuffers(): void
    {
        $removable = PHP_OUTPUT_HANDLER_CLEANABLE | PHP_OUTPUT_HANDLER_REMOVABLE;
        for ($level = ob_get_level(); $level > 0; $level--) {
            $status = ob_get_status();
            if ((((int) ($status['flags'] ?? 0)) & $removable) !== $removable || !ob_end_clean()) {
                return;
            }
        }
    }

    /**
     * @param callable(): void $writeBody
     */
    private static function serve(WP_REST_Response $response, callable $writeBody): void
    {
        add_filter(
            'rest_pre_serve_request',
            static function ($served, $result, $request) use ($response, $writeBody) {
                if ($served || $result !== $response) {
                    return $served;
                }

                $method = $request instanceof WP_REST_Request ? $request->get_method() : '';
                if ($method !== 'HEAD') {
                    $writeBody();
                }

                return true;
            },
            10,
            3
        );
    }
}
