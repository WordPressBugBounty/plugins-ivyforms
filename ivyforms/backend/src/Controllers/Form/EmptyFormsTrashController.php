<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Controllers\Form;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Form\FormTrashService;
use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Permanently deletes every trashed form the current user is allowed to delete.
 * The id list is resolved server-side; the request carries no body.
 *
 * @package IvyForms\Controllers\Form
 */
class EmptyFormsTrashController extends Controller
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
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        $canDelete = IvyFormsAccess::hasImplicitElevatedAccess()
            ? null
            : function (int $formId): bool {
                return $this->routePermissionService->canDeleteForms($formId);
            };

        // A large Trash is emptied over several requests: the admin repeats this one until `done`.
        $result = $this->formTrashService->emptyTrash($canDelete, TrashQueryHelper::deleteDeadline());

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => $result,
        ], 200);
    }
}
