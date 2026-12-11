<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Infrastructure\WP\REST\RestResponseBody;
use WP_REST_Response;

/**
 * The REST response that carries a generated PDF, with headers that keep a private
 * document out of caches and search results.
 */
final class PdfDownloadResponse
{
    public const ATTACHMENT = 'attachment';

    public const INLINE = 'inline';

    /**
     * @param string $disposition self::ATTACHMENT or self::INLINE
     */
    public static function from(PdfResult $result, string $disposition = self::ATTACHMENT): WP_REST_Response
    {
        $response = new WP_REST_Response(null, 200);
        foreach (wp_get_nocache_headers() as $name => $value) {
            if (is_string($value)) {
                $response->header($name, $value);
            }
        }

        $response->header('Content-Type', 'application/pdf');
        $response->header('X-Content-Type-Options', 'nosniff');
        $response->header('X-Robots-Tag', 'noindex');
        $response->header(
            'Content-Disposition',
            RestResponseBody::contentDisposition(
                $disposition === self::INLINE ? self::INLINE : self::ATTACHMENT,
                $result->getFilename()
            )
        );
        $response->header('Content-Length', (string) $result->getSize());

        RestResponseBody::content($response, $result->getBytes());

        return $response;
    }
}
