<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Controllers\Form;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Form\FormTrashService;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Restores forms from Trash. One id and many ids share this route.
 *
 * @package IvyForms\Controllers\Form
 */
class RestoreFormsController extends Controller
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

        $result  = $this->formTrashService->restoreFormsNotBeingDeleted($ids);
        $blocked = count($result['blockedIds']);
        if ($result['restored'] === 0 && $blocked > 0) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['form_restore_blocked_deleting']
            );
        }

        // The other selected forms are restored; the ones being deleted stay in Trash, with the reason.
        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => [
                'restored' => $result['restored'],
                'blocked'  => $blocked,
                'warning'  => $blocked > 0
                    ? BackendStrings::getExceptionStrings()['form_restore_blocked_deleting']
                    : '',
            ],
        ], 200);
    }
}
