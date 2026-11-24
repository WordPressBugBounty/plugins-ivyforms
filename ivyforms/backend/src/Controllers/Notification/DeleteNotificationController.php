<?php

namespace IvyForms\Controllers\Notification;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Notification\NotificationService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class DeleteNotificationController
 *
 * @package IvyForms\Controllers\Notification
 */
class DeleteNotificationController extends Controller
{
    private NotificationService $notificationService;

    private FormService $formService;

    public function __construct(NotificationService $notificationService, FormService $formService)
    {
        $this->notificationService = $notificationService;
        $this->formService = $formService;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     *
     * @throws InvalidArgumentException
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));
        $notificationId = Sanitizer::sanitizeId($data->get_param('id'));

        if (empty($notificationId)) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['notification_id_required']
            );
        }

        // A form in Trash is read-only until Restore, its notifications included.
        $this->formService->assertFormNotTrashed(
            $this->notificationService->getNotificationById($notificationId)->getFormId()
        );

        $this->notificationService->deleteNotification($notificationId);

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => []
        ], 200);
    }
}
