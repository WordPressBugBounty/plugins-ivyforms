<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Form;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Form\FormTrashService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class DeleteFormController
 *
 * Moves a single form to Trash. Permanent removal is PermanentlyDeleteFormsController.
 * While Trash is off (flag off or schema not ready), the form is deleted permanently, as before.
 *
 * @package IvyForms\Controllers\Form
 */
class DeleteFormController extends Controller
{
    private FormTrashService $formTrashService;

    public function __construct(FormTrashService $formTrashService)
    {
        $this->formTrashService = $formTrashService;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     *
     * @throws InvalidArgumentException
     * @throws ForbiddenException
     * @throws QueryExecutionException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        // Check if the form ID is provided
        if (empty($data->get_param('id'))) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['form_id_required']
            );
        }

        // Sanitize the input data
        $formId = Sanitizer::sanitizeId($data->get_param('id'));

        if (!TrashQueryHelper::isTrashEnabled()) {
            $this->formTrashService->permanentlyDeleteForms([$formId]);

            return new WP_REST_Response([
                'message' => BackendStrings::getCommonStrings()['ok'],
                'data'    => []
            ], 200);
        }

        $this->formTrashService->trashForms([$formId]);

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => []
        ], 200);
    }
}
