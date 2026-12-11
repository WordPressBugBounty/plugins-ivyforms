<?php

namespace IvyForms\Controllers\Square;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Payment\SquareLocationService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Saves the Square location that payments are taken at.
 */
class SquareSelectLocationController extends Controller
{
    private SquareLocationService $squareLocationService;

    public function __construct(SquareLocationService $squareLocationService)
    {
        $this->squareLocationService = $squareLocationService;
    }

    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        $locationId = (string) Sanitizer::sanitizeText((string) $data->get_param('locationId'));

        if (!$this->squareLocationService->selectLocation($locationId)) {
            throw new InvalidArgumentException(
                BackendStrings::getPaymentStrings()['square_location_update_failed']
            );
        }

        return new WP_REST_Response(
            [
                'message' => BackendStrings::getPaymentStrings()['square_location_updated'],
                'data' => ['locationId' => $locationId],
            ],
            200
        );
    }
}
