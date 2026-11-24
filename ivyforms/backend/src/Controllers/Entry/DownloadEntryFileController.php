<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Services\Entry\UploadedFileAccessService;
use IvyForms\Services\Entry\UploadedFileDownloadResponse;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Entry\UploadedFile;
use Throwable;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Streams one uploaded entry file.
 *
 * Does not extend the JSON controller base: a successful response carries the file, built
 * by UploadedFileDownloadResponse (shared with the recipient link route). The route
 * permission callback and UploadedFileAccessService both require
 * view_download_uploaded_files.
 */
class DownloadEntryFileController
{
    private UploadedFileAccessService $uploadedFileAccess;

    private UploadedFileDownloadResponse $downloadResponse;

    public function __construct(
        UploadedFileAccessService $uploadedFileAccess,
        UploadedFileDownloadResponse $downloadResponse
    ) {
        $this->uploadedFileAccess = $uploadedFileAccess;
        $this->downloadResponse = $downloadResponse;
    }

    /**
     * @param WP_REST_Request<array<string, mixed>> $data
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        try {
            return $this->downloadResponse->serve($this->requestedFile($data), $data, true);
        } catch (Throwable $exception) {
            return $this->failFromException($exception);
        }
    }

    private function failFromException(Throwable $exception): WP_REST_Response
    {
        if ($exception instanceof ForbiddenException) {
            return $this->fail(403, $exception->getMessage());
        }

        if ($exception instanceof NotFoundException) {
            return $this->fail(404, $exception->getMessage());
        }

        if ($exception instanceof InvalidArgumentException) {
            return $this->fail(400, $exception->getMessage());
        }

        return $this->failUnexpected($exception);
    }

    /**
     * @param WP_REST_Request<array<string, mixed>> $data
     *
     * @throws ForbiddenException
     * @throws InvalidArgumentException
     * @throws NotFoundException
     */
    private function requestedFile(WP_REST_Request $data): UploadedFile
    {
        Sanitizer::verifyNonce($this->requestNonce($data));

        $entryId = Sanitizer::sanitizeId((int) $data->get_param('id'));
        // Whole numbers only: '48abc', '0.9' or a list is not an id or an index.
        $fieldId = Sanitizer::sanitizePositiveIntParam($data->get_param('fieldId'));
        $index = $this->fileIndex($data->get_param('index'));

        return $this->uploadedFileAccess->resolve($entryId, $fieldId, $index);
    }

    /**
     * @param WP_REST_Request<array<string, mixed>> $data
     */
    private function requestNonce(WP_REST_Request $data): ?string
    {
        $nonce = $data->get_header('X-WP-Nonce');
        if (is_string($nonce) && $nonce !== '') {
            return $nonce;
        }

        $queryNonce = $data->get_param('_wpnonce');

        return is_string($queryNonce) ? $queryNonce : null;
    }

    /**
     * @param mixed $index
     */
    private function fileIndex($index): int
    {
        if ($index === null || $index === '') {
            return 0;
        }

        if ((!is_int($index) && !is_string($index)) || !ctype_digit((string) $index)) {
            throw new InvalidArgumentException(BackendStrings::getExceptionStrings()['invalid_id']);
        }

        return (int) $index;
    }

    private function failUnexpected(Throwable $exception): WP_REST_Response
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('IvyForms file download failed: ' . $exception->getMessage());
        }

        return $this->fail(500, BackendStrings::getExceptionStrings()['unknown_error']);
    }

    private function fail(int $status, string $message): WP_REST_Response
    {
        return new WP_REST_Response(
            [
                'message' => $message,
                'data'    => [],
            ],
            $status
        );
    }
}
