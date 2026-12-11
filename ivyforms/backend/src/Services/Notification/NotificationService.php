<?php

namespace IvyForms\Services\Notification;

use IvyForms\Common\Helpers\MessageBeforeSaveFilter;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Sanitizer\HtmlSanitizer;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Entity\Notification\Notification;
use IvyForms\Factory\Notification\NotificationFactory;
use IvyForms\Repository\Notification\NotificationRepositoryInterface;
use IvyForms\Services\Entry\UploadedFileRecipientLink;
use IvyForms\Services\Placeholder\PlaceholderService;
use IvyForms\Services\Media\ImageService;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\Services\Mailer\MailerService;
use IvyForms\Services\Multilingual\FormTranslationApplier;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
class NotificationService
{
    private NotificationRepositoryInterface $notificationRepository;
    private ImageService $imageService;
    private FormTranslationApplier $formTranslationApplier;

    // Constructor injection for the NotificationRepository via PHP-DI
    public function __construct(
        NotificationRepositoryInterface $notificationRepository,
        ImageService $imageService,
        FormTranslationApplier $formTranslationApplier
    ) {
        $this->notificationRepository = $notificationRepository;
        $this->imageService = $imageService;
        $this->formTranslationApplier = $formTranslationApplier;
    }

    /**
     * Get all notifications from the repository.
     *
     * @return array<mixed>|null
     */
    public function getAllNotifications(): ?array
    {
        return $this->notificationRepository->getAll();
    }

    /**
     * Create a new notification.
     *
     * @param Notification $notificationData
     *
     * @return int Notification ID
     */
    public function createNotification(Notification $notificationData): int
    {
        // Process images in message content before saving
        $message = MessageBeforeSaveFilter::notification(
            $notificationData->getMessage(),
            $notificationData->getFormId()
        );
        if (!empty($message)) {
            $processedMessage = $this->imageService->processImagesInContent($message, 'notification');
            $notificationData->setMessage($processedMessage);
        }

        $notificationId = $this->notificationRepository->add($notificationData);
        $notificationData->setId($notificationId);
        $this->fireAfterPersist($notificationData, $notificationId, $notificationData->getFormId(), 'create');

        return $notificationId;
    }

    /**
     * Get a specific notification by its ID.
     *
     * @param int $notificationId
     *
     * @return object NotificationEntity
     *
     * @throws NotFoundException If the notification is not found
     */
    public function getNotificationById(int $notificationId): object
    {
        $notification = $this->notificationRepository->getById($notificationId);

        if (!$notification) {
            throw new NotFoundException(
                BackendStrings::getExceptionStrings()['notification_not_found']
            );
        }

        return $notification;
    }

    /**
     * Update an existing notification.
     *
     * The stored form is kept, so an update can never move a notification onto another
     * form, and a notification ID in the body must match the route ID the permission
     * check was made for.
     *
     * @param int $notificationId Notification ID from the route
     * @param Notification $notificationData
     *
     * @return bool
     *
     * @throws InvalidArgumentException|NotFoundException
     */
    public function updateNotification(int $notificationId, Notification $notificationData): bool
    {
        $submittedId = $notificationData->getId();
        if ($notificationId < 1 || ($submittedId !== 0 && $submittedId !== $notificationId)) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_request_data']
            );
        }

        /** @var Notification $storedNotification */
        $storedNotification = $this->getNotificationById($notificationId);

        $notificationData->setId($notificationId);
        $notificationData->setFormId($storedNotification->getFormId());

        // Process images in message content before saving
        $message = MessageBeforeSaveFilter::notification(
            $notificationData->getMessage(),
            $notificationData->getFormId()
        );
        if (!empty($message)) {
            $processedMessage = $this->imageService->processImagesInContent($message, 'notification');
            $notificationData->setMessage($processedMessage);
        }

        $updated = $this->notificationRepository->update($notificationId, $notificationData);
        if ($updated) {
            $this->fireAfterPersist($notificationData, $notificationId, $notificationData->getFormId(), 'update');
        }

        return $updated;
    }

    /**
     * Delete a notification by its ID.
     *
     * @param int $notificationId
     *
     * @return int
     */
    public function deleteNotification(int $notificationId): int
    {
        $notification = $this->notificationRepository->getById($notificationId);
        $deleted = $this->notificationRepository->delete($notificationId);
        if ($deleted && $notification instanceof Notification) {
            $this->fireAfterPersist($notification, $notificationId, $notification->getFormId(), 'delete');
        }

        return $deleted;
    }

    /**
     * Delete multiple notifications by their IDs.
     *
     * @param array<int> $notificationIds
     *
     * @return int Number of deleted notifications
     */
    public function deleteNotifications(array $notificationIds): int
    {
        $formIds = [];
        foreach ($notificationIds as $notificationId) {
            $notification = $this->notificationRepository->getById((int) $notificationId);
            if ($notification instanceof Notification) {
                $formIds[$notification->getFormId()] = $notification;
            }
        }

        $deleted = $this->notificationRepository->deleteMany($notificationIds);
        foreach ($formIds as $formId => $notification) {
            $this->fireAfterPersist($notification, $notification->getId(), (int) $formId, 'delete');
        }

        return $deleted;
    }

    /**
     * Get notifications by form ID.
     *
     * @param int $formId
     *
     * @return array<Notification>
     */
    public function getNotificationsByFormId(int $formId): array
    {
        return $this->notificationRepository->getAllById($formId);
    }

    /**
     * Get active notifications by form ID.
     *
     * @param int $formId
     *
     * @return array<Notification>
     *
     */
    public function getActiveNotificationsByFormId(int $formId): array
    {
        $notification = $this->notificationRepository->getAllActiveById($formId);

        // TODO Implement handling no notifications found, but do not return an error to the user
        // For now, log the error if WP_DEBUG is enabled
        if (!$notification && defined('WP_DEBUG') && WP_DEBUG) {
            error_log(BackendStrings::getExceptionStrings()['active_notif_not_found']);
        }

        return $notification;
    }

    /**
     * Delete notifications by multiple form IDs.
     *
     * @param array<int> $formIds
     *
     * @return int Number of deleted notifications
     * @throws InvalidArgumentException If no form IDs are provided
     */
    public function deleteNotificationsByFormIds(array $formIds): int
    {
        if (empty($formIds)) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['no_form_ids_provided']
            );
        }

        return $this->notificationRepository->deleteManyByForeignKeyValues($formIds);
    }

    /**
     * Duplicate notifications from one form to another.
     *
     * @param int $originalFormId
     * @param int $newFormId
     *
     * @return void
     * @throws NotFoundException
     * @throws InvalidArgumentException
     */
    public function duplicateNotifications(int $originalFormId, int $newFormId): void
    {
        $notifications = $this->getNotificationsByFormId($originalFormId);
        foreach ($notifications as $notification) {
            $notificationData = $notification->toArray();
            unset($notificationData['id']);
            $notificationData['formId'] = $newFormId;

            $this->createNotification(NotificationFactory::create($notificationData));
        }
    }

    /**
     * Search notifications with pagination and sorting
     *
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public function searchNotifications(array $params): array
    {
        return $this->notificationRepository->search($params);
    }

    /**
     * Create a default notification for a form.
     *
     * @param int $formId
     * @param string $formName
     * @param string $adminEmail
     *
     * @return void
     * @throws InvalidArgumentException|QueryExecutionException
     */
    public function createDefaultNotificationForForm(int $formId, string $formName, string $adminEmail): void
    {
        $defaultNotification = [
            'formId'      => $formId,
            'name'        => BackendStrings::getAllFormsStrings()['admin_notification_email'],
            'sender'      => $adminEmail,
            'receiver'    => $adminEmail,
            'enabled'     => 1,
            'subject'     => $formName,
            'message'     => '{{all_data}}',
            'smartLogic'  => [
                'enabled' => false,
                'match' => 'any',
                'rules' => [],
            ],
        ];
        $notification = NotificationFactory::create($defaultNotification);
        $notificationId = $this->createNotification($notification);
        if (!$notificationId) {
            throw new QueryExecutionException(
                BackendStrings::getSettingsFormBuilderStrings()['failed_to_create_default_notification']
            );
        }
        $notification->setId($notificationId);
    }

    /**
     * Process notifications for the form.
     *
     * @param int $formId
     * @param array<mixed> $submissionData
     * @param array<mixed> $formFields
     * @param array<string, mixed> $fieldData
     * @param array<string, mixed> $generalData
     * @param MailerService $mailerService
     * @param array<string, string> $fieldLabels
     * @param string|null $language Submission language code, or null for the provider default
     * @return bool
     */
    public function processNotifications(
        int $formId,
        array $submissionData,
        array $formFields,
        array $fieldData,
        array $generalData,
        MailerService $mailerService,
        array $fieldLabels = [],
        ?string $language = null
    ): bool {
        $activeNotifications = $this->getActiveNotificationsByFormId($formId);
        $exceptionStrings = BackendStrings::getExceptionStrings();

        foreach ($activeNotifications as $notification) {
            if (empty($notification->getNotificationContact()->getReceiver())) {
                continue;
            }

            if (!$this->passesSendConditions($notification, $formId, $submissionData, $formFields)) {
                continue;
            }

            if (
                !$this->dispatchNotificationEmail(
                    $notification,
                    $formId,
                    $submissionData,
                    $formFields,
                    $fieldData,
                    $generalData,
                    $mailerService,
                    $fieldLabels,
                    $exceptionStrings,
                    $language
                )
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Send notifications of a stored entry again (Pro "Resend notification").
     *
     * Each one goes through the same conditions, placeholders, translations and attachments as on
     * submission; the caller rebuilds the submission context from the stored entry. When
     * `$recipients` is not empty it replaces To, CC and BCC for this send only.
     *
     * @param Notification[] $notifications
     * @param array{
     *     formId: int,
     *     submissionData: array<mixed>,
     *     formFields: array<mixed>,
     *     fieldData: array<string, mixed>,
     *     generalData: array<string, mixed>,
     *     fieldLabels: array<string, string>
     * } $context
     * @param string[] $recipients
     * @return array{sent: int, skipped: int, failed: int, sentIds: list<int>, error: string} `skipped`:
     *     conditions not met or no recipient; `error`: the last reason a send failed
     */
    public function resendNotifications(
        array $notifications,
        array $context,
        MailerService $mailerService,
        array $recipients = []
    ): array {
        $result = ['sent' => 0, 'skipped' => 0, 'failed' => 0, 'sentIds' => [], 'error' => ''];
        $recipients = array_values(array_filter($recipients, static function ($address): bool {
            return is_string($address)
                && !Sanitizer::containsEmailHeaderInjection($address)
                && Sanitizer::isValidEmail($address);
        }));

        $recordMailError = static function ($error) use (&$result): void {
            if ($error instanceof \WP_Error) {
                $result['error'] = $error->get_error_message();
            }
        };
        add_action('wp_mail_failed', $recordMailError);

        try {
            foreach ($notifications as $notification) {
                $mailFailuresBefore = did_action('wp_mail_failed');
                $outcome = $this->resendNotification($notification, $context, $mailerService, $recipients);
                if ($outcome === 'invalid_address') {
                    $result['failed']++;
                    $result['error'] = BackendStrings::getExceptionStrings()['notification_invalid_address'];
                    continue;
                }

                // A pre_wp_mail short-circuit fails without firing wp_mail_failed, so it gives no reason.
                if ($outcome === 'failed' && did_action('wp_mail_failed') === $mailFailuresBefore) {
                    $result['error'] = BackendStrings::getExceptionStrings()['notification_send_failed'];
                }

                $result[$outcome]++;
                if ($outcome === 'sent') {
                    $result['sentIds'][] = $notification->getId();
                }
            }
        } finally {
            remove_action('wp_mail_failed', $recordMailError);
        }

        return $result;
    }

    /**
     * @param array{
     *     formId: int,
     *     submissionData: array<mixed>,
     *     formFields: array<mixed>,
     *     fieldData: array<string, mixed>,
     *     generalData: array<string, mixed>,
     *     fieldLabels: array<string, string>
     * } $context
     * @param string[] $recipients
     * @return string sent|skipped|failed|invalid_address
     */
    private function resendNotification(
        Notification $notification,
        array $context,
        MailerService $mailerService,
        array $recipients
    ): string {
        $formId = $context['formId'];
        $hasRecipient = $recipients !== [] || $notification->getNotificationContact()->getReceiver() !== '';
        if (
            !$hasRecipient
            || !$this->passesSendConditions($notification, $formId, $context['submissionData'], $context['formFields'])
        ) {
            return 'skipped';
        }

        $exceptionStrings = BackendStrings::getExceptionStrings();
        $entryId = (int) ($context['generalData']['entry_id'] ?? 0);
        $this->applySubmissionTranslations($notification, $formId, null);
        $hydrated = $this->hydrateNotificationForSend(
            $notification,
            UploadedFileRecipientLink::signStoredFilesInList($context['fieldData'], $formId, $entryId),
            $context['generalData'],
            $context['fieldLabels'],
            $exceptionStrings,
            $recipients
        );
        if (!$hydrated) {
            return 'invalid_address';
        }

        $sent = $this->sendHydratedNotificationEmail(
            $notification,
            $formId,
            $entryId,
            $context['submissionData'],
            $context['formFields'],
            $context['fieldData'],
            $mailerService,
            $exceptionStrings
        );

        return $sent ? 'sent' : 'failed';
    }

    /**
     * Whether a notification's conditions (Pro smart logic) let it send for this submission.
     *
     * @param array<mixed> $submissionData
     * @param array<mixed> $formFields
     */
    private function passesSendConditions(
        Notification $notification,
        int $formId,
        array $submissionData,
        array $formFields
    ): bool {
        return (bool) apply_filters(
            'ivyforms/notification/should_send',
            true,
            $notification->getSmartLogic(),
            $submissionData,
            $formFields,
            $notification,
            $formId
        );
    }

    /**
     * Resolve placeholders, apply attachments, and send one notification email.
     *
     * @param Notification $notification
     * @param int $formId
     * @param array<mixed> $submissionData
     * @param array<mixed> $formFields
     * @param array<string, mixed> $fieldData
     * @param array<string, mixed> $generalData
     * @param MailerService $mailerService
     * @param array<string, string> $fieldLabels
     * @param array<string, string> $exceptionStrings
     * @param string|null $language
     * @return bool False when sender/receiver are invalid; true otherwise (send failure is logged)
     */
    private function dispatchNotificationEmail(
        Notification $notification,
        int $formId,
        array $submissionData,
        array $formFields,
        array $fieldData,
        array $generalData,
        MailerService $mailerService,
        array $fieldLabels,
        array $exceptionStrings,
        ?string $language = null
    ): bool {
        $this->applySubmissionTranslations($notification, $formId, $language);
        $entryId = (int) ($generalData['entry_id'] ?? 0);

        if (
            !$this->hydrateNotificationForSend(
                $notification,
                UploadedFileRecipientLink::signStoredFilesInList($fieldData, $formId, $entryId),
                $generalData,
                $fieldLabels,
                $exceptionStrings
            )
        ) {
            return false;
        }

        $this->sendHydratedNotificationEmail(
            $notification,
            $formId,
            $entryId,
            $submissionData,
            $formFields,
            $fieldData,
            $mailerService,
            $exceptionStrings
        );

        return true;
    }

    /**
     * Resolve and apply sender/receiver/replyTo/cc/bcc/subject/message onto the notification.
     *
     * @param Notification $notification
     * @param array<string, mixed> $fieldData
     * @param array<string, mixed> $generalData
     * @param array<string, string> $fieldLabels
     * @param array<string, string> $exceptionStrings
     * @param string[] $recipients Validated addresses that replace To, CC and BCC, when not empty
     */
    private function hydrateNotificationForSend(
        Notification $notification,
        array $fieldData,
        array $generalData,
        array $fieldLabels,
        array $exceptionStrings,
        array $recipients = []
    ): bool {
        $contact = $notification->getNotificationContact();
        $sender = $this->resolveAddress($contact->getSender(), $fieldData, $generalData, $fieldLabels);
        $receiver = $recipients !== []
            ? implode(', ', $recipients)
            : $this->resolveAddress($contact->getReceiver(), $fieldData, $generalData, $fieldLabels);

        if ($sender === '' || $receiver === '') {
            error_log(
                $exceptionStrings['error_log_invalid_email'] . $sender . ' ' . $receiver
            );
            return false;
        }

        $contact->setSender($sender);
        $contact->setReceiver($receiver);
        $contact->setReplyTo(
            $this->resolveReplyTo($contact->getReplyTo(), $sender, $fieldData, $generalData, $fieldLabels)
        );
        $contact->setCc(
            $recipients !== []
                ? ''
                : $this->resolveAddressList($contact->getCc(), $fieldData, $generalData, $fieldLabels)
        );
        $contact->setBcc(
            $recipients !== []
                ? ''
                : $this->resolveAddressList($contact->getBcc(), $fieldData, $generalData, $fieldLabels)
        );
        $notification->setSubject(
            PlaceholderService::replacePlaceholdersAsSingleLine(
                $notification->getSubject(),
                $fieldData,
                $generalData,
                $fieldLabels,
                $notification
            )
        );
        $notification->setMessage(
            $this->buildSafeMessage(
                $notification->getMessage(),
                $fieldData,
                $generalData,
                $fieldLabels,
                $notification
            )
        );

        return true;
    }

    /**
     * @param Notification $notification
     * @param int $formId
     * @param int $entryId 0 when the form does not store entries
     * @param array<mixed> $submissionData
     * @param array<mixed> $formFields
     * @param array<string, mixed> $fieldData
     * @param MailerService $mailerService
     * @param array<string, string> $exceptionStrings
     * @return bool Whether the email was sent
     */
    private function sendHydratedNotificationEmail(
        Notification $notification,
        int $formId,
        int $entryId,
        array $submissionData,
        array $formFields,
        array $fieldData,
        MailerService $mailerService,
        array $exceptionStrings
    ): bool {
        $attachments = $this->resolveEmailAttachments(
            $notification,
            $submissionData,
            $formFields,
            $fieldData,
            $formId,
            $entryId
        );
        $notification->setMessage(
            UploadedFileRecipientLink::signStoredFiles($notification->getMessage(), $formId, $entryId)
        );

        $sent = $mailerService->sendEmail(
            $notification,
            UploadedFileRecipientLink::signStoredFilesInList($submissionData, $formId, $entryId),
            $attachments
        );

        if ($sent) {
            return true;
        }

        error_log($exceptionStrings['error_log_failed_send'] . ' ' . $formId);

        return false;
    }

    /**
     * @param string $template
     * @param string $sender
     * @param array<string, mixed> $fieldData
     * @param array<string, mixed> $generalData
     * @param array<string, string> $fieldLabels
     */
    private function resolveReplyTo(
        string $template,
        string $sender,
        array $fieldData,
        array $generalData,
        array $fieldLabels
    ): string {
        $replyTo = $this->resolveAddress($template, $fieldData, $generalData, $fieldLabels);

        return $replyTo !== '' ? $replyTo : $sender;
    }

    /**
     * @param Notification $notification
     * @param array<mixed> $submissionData
     * @param array<mixed> $formFields
     * @param array<string, mixed> $fieldData
     * @param int $formId
     * @param int $entryId 0 when the form does not store entries
     * @return string[]
     */
    private function resolveEmailAttachments(
        Notification $notification,
        array $submissionData,
        array $formFields,
        array $fieldData,
        int $formId,
        int $entryId
    ): array {
        /**
         * Local file paths to attach to the notification email (Pro file attachments).
         *
         * @since 1.2.0
         *
         * @param mixed $attachments
         * @param \IvyForms\Entity\Notification\Notification $notification
         * @param array<string, mixed> $submissionData
         * @param array<int, mixed> $formFields
         * @param array<string, mixed> $fieldData
         * @param int $formId
         * @param int $entryId 0 when the form does not store entries
         */
        $attachments = apply_filters(
            'ivyforms/notification/email_attachments',
            [],
            $notification,
            $submissionData,
            $formFields,
            $fieldData,
            $formId,
            $entryId
        );

        if (!is_array($attachments)) {
            return [];
        }

        $paths = [];
        foreach ($attachments as $path) {
            if (!is_string($path) || $path === '') {
                continue;
            }
            $paths[] = $path;
        }

        return $paths;
    }

    /**
     * Resolve an email address template that may contain placeholders
     *
     * Returns the original replaced string when valid, or empty string when invalid.
     *
     * @param string $template
     * @param array<string,mixed> $fieldData
     * @param array<string,mixed> $generalData
     * @param array<string,string> $fieldLabels
     * @return string
     */
    private function resolveAddress(string $template, array $fieldData, array $generalData, array $fieldLabels): string
    {
        if (Sanitizer::containsEmailHeaderInjection($template)) {
            return '';
        }

        $rawReplaced = PlaceholderService::replacePlaceholdersAsText(
            $template,
            $fieldData,
            $generalData,
            $fieldLabels
        );

        if (Sanitizer::containsEmailHeaderInjection($rawReplaced)) {
            return '';
        }

        $emailCandidate = $rawReplaced;
        if (preg_match('/<([^>]+)>/', $rawReplaced, $match)) {
            $emailCandidate = trim($match[1]);
        }

        return Sanitizer::isValidEmail($emailCandidate) ? $rawReplaced : '';
    }

    /**
     * Resolve a comma-separated list of email address templates.
     *
     * @param string $template
     * @param array<string,mixed> $fieldData
     * @param array<string,mixed> $generalData
     * @param array<string,string> $fieldLabels
     * @return string
     */
    private function resolveAddressList(
        string $template,
        array $fieldData,
        array $generalData,
        array $fieldLabels
    ): string {
        $template = trim($template);
        if ($template === '') {
            return '';
        }

        $parts = array_map('trim', explode(',', $template));
        $resolved = [];

        foreach ($parts as $part) {
            if ($part === '' || Sanitizer::containsEmailHeaderInjection($part)) {
                continue;
            }

            $address = $this->resolveAddress($part, $fieldData, $generalData, $fieldLabels);
            if ($address !== '') {
                $resolved[] = $address;
            }
        }

        return implode(', ', $resolved);
    }

    /**
     * Build a sanitized HTML message from a template with placeholders.
     *
     * @param string $template
     * @param array<string,mixed> $fieldData
     * @param array<string,mixed> $generalData
     * @param array<string,string> $fieldLabels
     * @param Notification $notification
     * @return string
     */
    private function buildSafeMessage(
        string $template,
        array $fieldData,
        array $generalData,
        array $fieldLabels,
        Notification $notification
    ): string {
        $message = PlaceholderService::replacePlaceholders(
            $template,
            $fieldData,
            $generalData,
            $fieldLabels,
            $notification
        );

        return HtmlSanitizer::sanitizeHtmlContent($message);
    }

    private function applySubmissionTranslations(
        Notification $notification,
        int $formId,
        ?string $language
    ): void {
        $notification->setSubject(
            $this->formTranslationApplier->translateNotificationSubject(
                $formId,
                $notification->getId(),
                $notification->getSubject(),
                $language
            )
        );
        $notification->setMessage(
            $this->formTranslationApplier->translateNotificationMessage(
                $formId,
                $notification->getId(),
                $notification->getMessage(),
                $language
            )
        );
    }

    /**
     * @param Notification $notification
     */
    private function fireAfterPersist(
        Notification $notification,
        int $notificationId,
        int $formId,
        string $context
    ): void {
        /**
         * After a notification is created, updated, or deleted.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - Notification $notification
         * - int $notificationId
         * - int $formId
         * - string $context create|update|delete
         */
        do_action('ivyforms/notification/after_persist', $notification, $notificationId, $formId, $context);
    }
}
