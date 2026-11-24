<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

use IvyForms\ValueObjects\Entry\UploadedFile;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Lets add-ons answer an uploaded file request before the file is served.
 */
final class UploadedFileAccessResponse
{
    /**
     * @param WP_REST_Request<array<string, mixed>> $data
     */
    public static function filter(UploadedFile $file, WP_REST_Request $data): ?WP_REST_Response
    {
        /**
         * Filters the response sent instead of an uploaded entry file.
         *
         * Runs on both download routes once the request is authorized and the
         * file is resolved. Return a WP_REST_Response to send it in place of the
         * file (for example an access challenge); null serves the file.
         *
         * @since 1.6.0
         *
         * @param WP_REST_Response|null $response Response to send instead of the file.
         * @param array{path: string, name: string, mime: string, size: int|null,
         *     entryId: int, fieldId: int, index: int} $file Resolved file;
         *     entryId/fieldId/index are 0 when no entry field references the file.
         * @param WP_REST_Request<array<string, mixed>> $data Current request (GET or POST).
         */
        $response = apply_filters('ivyforms/entry/file/access_response', null, $file->toArray(), $data);

        return $response instanceof WP_REST_Response ? $response : null;
    }
}
