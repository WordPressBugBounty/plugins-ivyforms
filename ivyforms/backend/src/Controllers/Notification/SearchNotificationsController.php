<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Notification;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Notification\NotificationService;
use IvyForms\Services\Permissions\AdminFormListPermissionService;
use IvyForms\Services\Permissions\IvyFormsAccess;
use WP_REST_Request;
use WP_REST_Response;
use IvyForms\Services\Translations\BackendStrings;

class SearchNotificationsController extends Controller
{
    private NotificationService $notificationService;

    private FormService $formService;

    private AdminFormListPermissionService $adminFormListPermissionService;

    public function __construct(
        NotificationService $notificationService,
        FormService $formService,
        AdminFormListPermissionService $adminFormListPermissionService
    ) {
        $this->notificationService            = $notificationService;
        $this->formService                    = $formService;
        $this->adminFormListPermissionService = $adminFormListPermissionService;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     * @throws ForbiddenException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        // Sanitize the filtering data
        $params = Sanitizer::sanitizeSearchParams($data->get_query_params());

        // Rows and total count only cover forms the caller may edit, whatever the client filters
        if (!IvyFormsAccess::hasImplicitElevatedAccess()) {
            $allIdsUnique = $this->formService->getAllFormIds();
            $editableIds  = $this->adminFormListPermissionService->filterFormIdsEditable($allIdsUnique);
            if ($editableIds !== $allIdsUnique) {
                $params['visibleFormIds'] = $editableIds;
            }
        }

        // Call the searchNotifications method
        $notificationsArr = $this->notificationService->searchNotifications($params);

        // Map the data to an array format
        $notifications = array_map(fn($notification) => (array) $notification, $notificationsArr['data']);

        // Return the response with data and meta
        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data' => [
                'data' => $notifications,
                'meta' => $notificationsArr['meta'],
            ],
        ], 200);
    }
}
