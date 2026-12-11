<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Pdf;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Pdf\PdfSettingsOptions;
use IvyForms\Services\Pdf\PdfSettingsService;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The global PDF settings with the choices the settings page offers.
 */
class GetPdfSettingsController extends Controller
{
    private PdfSettingsService $pdfSettingsService;

    public function __construct(PdfSettingsService $pdfSettingsService)
    {
        $this->pdfSettingsService = $pdfSettingsService;
    }

    /**
     * @throws ForbiddenException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        return new WP_REST_Response(self::payload($this->pdfSettingsService->getGlobalSettings()), 200);
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public static function payload(array $settings): array
    {
        $logoUrl = (int) $settings['logoId'] > 0
            ? wp_get_attachment_image_url((int) $settings['logoId'], 'medium')
            : false;

        return [
            'settings' => $settings,
            'logoUrl'  => is_string($logoUrl) ? $logoUrl : '',
            'defaults' => PdfSettingsService::DEFAULTS,
            'options'  => PdfSettingsOptions::all(),
        ];
    }
}
