<?php

namespace IvyForms\Controllers\Notification;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Controllers\Controller;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Notification\NotificationService;
use IvyForms\Services\Permissions\PermissionResourceResolver;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class DeleteNotificationsController
 *
 * @package IvyForms\Controllers\Notification
 */
class DeleteNotificationsController extends Controller
{
    private NotificationService $notificationService;

    private RoutePermissionService $routePermissionService;

    private PermissionResourceResolver $permissionResourceResolver;

    private FormService $formService;

    public function __construct(
        NotificationService $notificationService,
        RoutePermissionService $routePermissionService,
        PermissionResourceResolver $permissionResourceResolver,
        FormService $formService
    ) {
        $this->notificationService            = $notificationService;
        $this->routePermissionService         = $routePermissionService;
        $this->permissionResourceResolver     = $permissionResourceResolver;
        $this->formService                    = $formService;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     *
     * @throws InvalidArgumentException
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));
        $notificationIds =  Sanitizer::sanitizeIds($data->get_param('ids'));

        if (empty($notificationIds)) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['notification_ids_required']
            );
        }

        foreach ($notificationIds as $notificationId) {
            $formId = $this->permissionResourceResolver->formIdFromNotificationId((int) $notificationId);
            if ($formId === null || !$this->routePermissionService->canEditForms($formId)) {
                throw new ForbiddenException('forbidden');
            }
            // A form in Trash is read-only until Restore, its notifications included.
            $this->formService->assertFormNotTrashed($formId);
        }

        $this->notificationService->deleteNotifications($notificationIds);

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => []
        ], 200);
    }
}
