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
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Permanently removes forms together with their entries, fields, notifications and confirmations.
 *
 * @package IvyForms\Controllers\Form
 */
class PermanentlyDeleteFormsController extends Controller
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

        // Forms with many entries are finished over several requests: the admin sends `remainingIds` again.
        // Only forms still in Trash: one restored in between (not reached yet, so not marked) stays.
        $result = $this->formTrashService->permanentlyDeleteFormsUntil(
            $this->formTrashService->filterTrashedIds($ids),
            TrashQueryHelper::deleteDeadline()
        );

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => [
                'deleted'      => $result['deleted'],
                'done'         => $result['remainingIds'] === [],
                'remainingIds' => $result['remainingIds'],
            ],
        ], 200);
    }
}
