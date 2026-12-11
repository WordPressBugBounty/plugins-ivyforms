<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Controllers\Field;

use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Field\DynamicChoicesService;
use IvyForms\ValueObjects\Field\DynamicChoicesSettings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Returns WordPress sources and the live choice list for a selected source.
 */
class GetDynamicChoicesController extends Controller
{
    private DynamicChoicesService $dynamicChoicesService;

    public function __construct(DynamicChoicesService $dynamicChoicesService)
    {
        $this->dynamicChoicesService = $dynamicChoicesService;
    }

    /**
     * @param WP_REST_Request<array<string, mixed>> $data
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        $params = Sanitizer::sanitizeDynamicChoicesParams($data->get_param('source'), $data->get_param('target'));
        $source = $params['source'];
        $target = $params['target'];

        $payload = [
            'postTypes' => $this->dynamicChoicesService->listPostTypes(),
            'taxonomies' => $this->dynamicChoicesService->listTaxonomies(),
        ];

        if (
            ($source === DynamicChoicesSettings::SOURCE_POST_TYPE
                || $source === DynamicChoicesSettings::SOURCE_TAXONOMY)
            && $target !== ''
        ) {
            $payload['choices'] = $this->dynamicChoicesService->getChoices($source, $target);
        }

        return new WP_REST_Response($payload, 200);
    }
}
