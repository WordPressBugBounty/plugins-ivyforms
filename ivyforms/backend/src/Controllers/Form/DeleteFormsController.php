<?php

namespace IvyForms\Controllers\Form;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Form\FormTrashService;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Moves forms to Trash. Permanent removal is PermanentlyDeleteFormsController.
 * While Trash is off (flag off or schema not ready), the forms are deleted permanently, as before.
 */
class DeleteFormsController extends Controller
{
    private FormTrashService $formTrashService;

    private RoutePermissionService $routePermissionService;

    public function __construct(
        FormTrashService $formTrashService,
        RoutePermissionService $routePermissionService
    ) {
        $this->formTrashService       = $formTrashService;
        $this->routePermissionService = $routePermissionService;
    }

    /**
     * Move forms to Trash by IDs
     *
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

        // Check if the form IDs are provided
        if (empty($data->get_params())) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_request_data']
            );
        }

        $ids = Sanitizer::sanitizeIds((array) $data->get_param('ids'));
        if ($ids === []) {
            return new WP_REST_Response([
                'success' => false,
                'message' => BackendStrings::getExceptionStrings()['invalid_or_missing_ids'],
            ], 400);
        }

        foreach ($ids as $formId) {
            if (!$this->routePermissionService->canDeleteForms((int) $formId)) {
                throw new ForbiddenException('forbidden');
            }
        }

        if (!TrashQueryHelper::isTrashEnabled()) {
            $this->formTrashService->permanentlyDeleteForms($ids);

            return new WP_REST_Response(
                [
                    'message' => BackendStrings::getCommonStrings()['ok'],
                    'data'    => [],
                ],
                200
            );
        }

        $trashed = $this->formTrashService->trashForms($ids);

        return new WP_REST_Response(
            [
                'message' => BackendStrings::getCommonStrings()['ok'],
                'data'    => ['trashed' => $trashed],
            ],
            200
        );
    }
}
