<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Pdf;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Pdf\PdfSettingsService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Saves the global PDF settings as one set. Each value is validated by PdfSettingsService;
 * an invalid one is replaced by its default.
 */
class UpdatePdfSettingsController extends Controller
{
    private PdfSettingsService $pdfSettingsService;

    public function __construct(PdfSettingsService $pdfSettingsService)
    {
        $this->pdfSettingsService = $pdfSettingsService;
    }

    /**
     * @throws ForbiddenException
     * @throws InvalidArgumentException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        $submitted = $data->get_param('settings');
        if (!is_array($submitted)) {
            throw new InvalidArgumentException(BackendStrings::getCommonStrings()['invalid_request_data']);
        }

        $settings = $this->pdfSettingsService->save(Sanitizer::sanitizePdfSettingsData($submitted));

        return new WP_REST_Response(GetPdfSettingsController::payload($settings), 200);
    }
}
