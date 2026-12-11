<?php

namespace IvyForms\Controllers\Notification;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Factory\Notification\NotificationFactory;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Notification\NotificationService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class UpdateNotificationController
 *
 * @package IvyForms\Controllers\Notification
 */
class UpdateNotificationController extends Controller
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
     * @throws QueryExecutionException
     * @throws InvalidArgumentException
     * @throws NotFoundException
     * @throws ForbiddenException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));
        // Validate and sanitize input data
        if (empty($data->get_params())) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_request_data']
            );
        }

        $params = Sanitizer::sanitizeNotificationData($data->get_params());

        $notification = NotificationFactory::create($params);

        // The route ID is the one the permission check was made for.
        $notificationId = (int) ($data->get_url_params()['id'] ?? 0);

        // A form in Trash is read-only until Restore, its notifications included.
        $this->formService->assertFormNotTrashed(
            $this->notificationService->getNotificationById($notificationId)->getFormId()
        );

        $this->notificationService->updateNotification($notificationId, $notification);

        if (!$notification->getId()) {
            throw new QueryExecutionException(
                BackendStrings::getSettingsFormBuilderStrings()['failed_to_update_notification'] . '.'
            );
        }

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => $notification->toArray()
        ], 200);
    }
}
