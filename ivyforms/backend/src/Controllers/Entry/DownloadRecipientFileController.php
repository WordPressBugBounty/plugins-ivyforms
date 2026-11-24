<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Infrastructure\WP\REST\RestResponseBody;
use IvyForms\Services\Entry\UploadedFileAccessService;
use IvyForms\Services\Entry\UploadedFileDownloadResponse;
use IvyForms\Services\Translations\BackendStrings;
use Throwable;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Streams one uploaded entry file from a signed notification link.
 *
 * The route is public and has no nonce: recipients open the link from an email,
 * usually without a WordPress session. The HMAC-signed, expiring token from
 * UploadedFileRecipientToken is the authorization. The file response is built by
 * UploadedFileDownloadResponse (shared with the admin download route); errors are a
 * short text page, because a person opens this link in a browser tab.
 */
class DownloadRecipientFileController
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
            $token = $data->get_param('token');
            $file = is_string($token) && $token !== ''
                ? $this->uploadedFileAccess->describeRecipientFile((string) Sanitizer::sanitizeText($token))
                : null;

            if ($file === null) {
                return $this->fail(404, BackendStrings::getExceptionStrings()['uploaded_file_not_found']);
            }

            return $this->downloadResponse->serve($file, $data, false);
        } catch (Throwable $exception) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms file link failed: ' . $exception->getMessage());
            }

            return $this->fail(500, BackendStrings::getExceptionStrings()['unknown_error']);
        }
    }

    private function fail(int $status, string $message): WP_REST_Response
    {
        $response = new WP_REST_Response(null, $status);
        RestResponseBody::message($response, $message);

        return $response;
    }
}
