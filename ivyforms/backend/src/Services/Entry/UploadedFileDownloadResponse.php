<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

use IvyForms\Infrastructure\WP\REST\RestResponseBody;
use IvyForms\ValueObjects\Entry\UploadedFile;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Builds the response of both uploaded file routes (admin download and signed recipient
 * link), so a file is sent the same way whichever route serves it: add-ons may answer
 * first, then one content type policy, the stored file name, and headers that keep a
 * private file out of caches.
 */
class UploadedFileDownloadResponse
{
    private const OPAQUE_CONTENT_TYPE = 'application/octet-stream';

    /**
     * Types a browser can paint without running script. SVG and every other
     * detected type are advertised as application/octet-stream.
     *
     * @var array<string, true>
     */
    private const INLINE_SAFE_CONTENT_TYPES = [
        'image/avif'               => true,
        'image/bmp'                => true,
        'image/gif'                => true,
        'image/heic'               => true,
        'image/heic-sequence'      => true,
        'image/heif'               => true,
        'image/heif-sequence'      => true,
        'image/jpeg'               => true,
        'image/png'                => true,
        'image/tiff'               => true,
        'image/vnd.microsoft.icon' => true,
        'image/webp'               => true,
        'image/x-icon'             => true,
    ];

    /**
     * The add-on's answer (ivyforms/entry/file/access_response, for example a password
     * page), or the file.
     *
     * @param WP_REST_Request<array<string, mixed>> $request
     * @param bool $allowInline Whether a raster image may open in the browser (the admin
     *                          viewing an entry). A recipient link always downloads.
     */
    public function serve(UploadedFile $file, WP_REST_Request $request, bool $allowInline): WP_REST_Response
    {
        return UploadedFileAccessResponse::filter($file, $request) ?? $this->download($file, $allowInline);
    }

    private function download(UploadedFile $file, bool $allowInline): WP_REST_Response
    {
        $contentType = $allowInline ? $this->inlineSafeContentType($file->getMime()) : self::OPAQUE_CONTENT_TYPE;
        $response = new WP_REST_Response(null, 200);
        foreach (wp_get_nocache_headers() as $name => $value) {
            if (is_string($value)) {
                $response->header($name, $value);
            }
        }

        $response->header('Content-Type', $contentType);
        $response->header('X-Content-Type-Options', 'nosniff');
        $response->header(
            'Content-Disposition',
            RestResponseBody::contentDisposition(
                $contentType === self::OPAQUE_CONTENT_TYPE ? 'attachment' : 'inline',
                $file->getName()
            )
        );
        if ($file->getSize() !== null) {
            $response->header('Content-Length', (string) $file->getSize());
        }

        RestResponseBody::file($response, $file->getPath());

        return $response;
    }

    /**
     * Keep a raster image type. Everything else downloads as opaque bytes.
     */
    private function inlineSafeContentType(string $mime): string
    {
        $mime = strtolower(trim($mime));
        $separator = strpos($mime, ';');
        if ($separator !== false) {
            $mime = trim(substr($mime, 0, $separator));
        }

        return isset(self::INLINE_SAFE_CONTENT_TYPES[$mime]) ? $mime : self::OPAQUE_CONTENT_TYPE;
    }
}
