<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Entity\Form\Form;
use IvyForms\Services\Confirmation\ConfirmationPayloadFilter;
use IvyForms\Services\Confirmation\ConfirmationService;
use IvyForms\Services\Entry\DraftEntryService;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Entry\UploadedFileRecipientLink;
use IvyForms\Services\Field\FieldDuplicateValidationService;
use IvyForms\Services\Field\FieldService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Mailer\MailerService;
use IvyForms\Services\Multilingual\SubmissionLanguageResolver;
use IvyForms\Services\Notification\NotificationService;
use IvyForms\Services\Payment\FormSubmissionPaymentService;
use IvyForms\Services\Payment\PaymentChargeHookDispatcher;
use IvyForms\Services\Placeholder\PlaceholderService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Response;

/**
 * Validates and processes form submissions (embed and public API).
 */
class FormSubmissionService
{
    private SubmissionUploadService $submissionUploadService;
    private FormService $formService;
    private FieldService $fieldService;
    private FieldDuplicateValidationService $fieldDuplicateValidationService;
    private SubmissionProtection $submissionProtection;
    private EntryService $entryService;
    private NotificationService $notificationService;
    private MailerService $mailerService;
    private ConfirmationService $confirmationService;
    private FormSubmissionPaymentService $formSubmissionPaymentService;
    private SubmissionLanguageResolver $submissionLanguageResolver;
    private PaymentChargeHookDispatcher $paymentChargeHookDispatcher;
    private DraftEntryService $draftEntryService;

    /**
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        SubmissionUploadService $submissionUploadService,
        FormService $formService,
        FieldService $fieldService,
        FieldDuplicateValidationService $fieldDuplicateValidationService,
        SubmissionProtection $submissionProtection,
        EntryService $entryService,
        NotificationService $notificationService,
        MailerService $mailerService,
        ConfirmationService $confirmationService,
        FormSubmissionPaymentService $formSubmissionPaymentService,
        SubmissionLanguageResolver $submissionLanguageResolver,
        DraftEntryService $draftEntryService
    ) {
        $this->submissionUploadService = $submissionUploadService;
        $this->formService = $formService;
        $this->fieldService = $fieldService;
        $this->fieldDuplicateValidationService = $fieldDuplicateValidationService;
        $this->submissionProtection = $submissionProtection;
        $this->entryService = $entryService;
        $this->notificationService = $notificationService;
        $this->mailerService = $mailerService;
        $this->confirmationService = $confirmationService;
        $this->formSubmissionPaymentService = $formSubmissionPaymentService;
        $this->submissionLanguageResolver = $submissionLanguageResolver;
        $this->paymentChargeHookDispatcher = new PaymentChargeHookDispatcher();
        $this->draftEntryService = $draftEntryService;
    }

    /**
     * @param array<string, mixed> $params Normalized submission payload
     * @param array<string, mixed> $uploadedFiles Multipart files from the transport layer
     * @param string $source Where the submission came from, a `SubmissionHold::SOURCE_*` value
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException|NotFoundException|ForbiddenException|ValidationException
     */
    public function processSubmission(
        array $params,
        array $uploadedFiles = [],
        ?int $formIdOverride = null,
        string $source = SubmissionHold::SOURCE_FORM
    ): array {
        $context = $this->buildSubmissionContext($params, $uploadedFiles, $formIdOverride);

        $duplicateResult = $this->buildDuplicateResultIfNeeded($context);
        if ($duplicateResult !== null) {
            return $duplicateResult;
        }

        do_action(
            'ivyforms/form/before_submission',
            $context['formId'],
            $context['submissionData'],
            $context['formFields'],
            $source
        );

        $heldStatus = SubmissionHold::lifecycleFor(
            $context['formId'],
            $context['submissionData'],
            $context['formFields'],
            $context['form'],
            $source
        );

        // Spam stops here, after the checks that refuse a submission (a closed form) and before
        // any payment, stored or held entry, email (a verification email included) or integration.
        $spamResult = $this->submissionProtection->stopSpam(
            $context,
            $this->formSubmissionPaymentService->findPaymentMethodField($context['formFields']),
            $heldStatus !== null
        );
        if ($spamResult !== null) {
            // Spam the form saves: a spam entry and the usual confirmation. Rejected spam threw.
            return $spamResult;
        }

        if ($heldStatus !== null) {
            return $this->holdSubmission($context, $heldStatus);
        }

        $paymentOutcome = $this->formSubmissionPaymentService->processWhenRequired(
            $context['params'],
            $context['form'],
            $context['formFields'],
            $context['submissionData'],
            $this->formSubmissionPaymentService->findPaymentMethodField($context['formFields'])
        );

        $this->paymentChargeHookDispatcher->dispatchFailureIfNeeded($context, $paymentOutcome);

        // What ends the submission before an entry is stored: a payment that failed or needs the
        // visitor's action, or spam on a payment form that charged nothing (a zero total), which
        // the check above left out as a paying submission.
        $earlyResult = $this->buildEarlyPaymentResult($paymentOutcome)
            ?? $this->submissionProtection->stopUnchargedSpam($context, $paymentOutcome);
        if ($earlyResult !== null) {
            return $earlyResult;
        }

        $entry = $this->persistEntryWithOrphanProtection(
            $context['form'],
            $context['formFields'],
            $context['submissionData'],
            $context['formId'],
            $paymentOutcome,
            $context['params']['resumeToken'] ?? null
        );
        if (isset($entry['payment_error'])) {
            $this->paymentChargeHookDispatcher->dispatchAbandonedCharge($context, $paymentOutcome);

            return $entry;
        }

        $paymentPersistenceResult = $this->persistPaymentWithOrphanProtection(
            $entry,
            $context['formId'],
            $paymentOutcome
        );
        if ($paymentPersistenceResult !== null) {
            $this->paymentChargeHookDispatcher->dispatchAbandonedCharge($context, $paymentOutcome);

            return $paymentPersistenceResult;
        }

        $entryId = (int) ($entry['id'] ?? 0);
        $this->submissionProtection->rememberSpamCheck($entryId, (int) $context['formId']);
        $this->formSubmissionPaymentService->recordOrderForEntry($entryId, $paymentOutcome);
        $entryId = $entry['id'] ?? null;
        $this->paymentChargeHookDispatcher->dispatchSuccessIfNeeded(
            (int) ($entryId ?? 0),
            $context,
            $paymentOutcome
        );

        $stages = $this->runPostPersistStages($context, $entryId);

        return $this->buildSuccessResult(
            $entry,
            $stages['notifications'],
            $stages['confirmation'],
            $paymentOutcome['confirmationDetails'] ?? []
        );
    }

    /**
     * entry_persisted, notifications, confirmation payload, after_submission, in that order.
     *
     * @param array{
     *     formId: int,
     *     form: Form,
     *     formFields: array<int, mixed>,
     *     submissionData: array<string, mixed>,
     *     fieldLabels: array<string, string>,
     *     language: string|null
     * } $context
     *
     * @return array{notifications: mixed, confirmation: array{message: string, result: array<string, mixed>|null}}
     */
    public function runPostPersistStages(array $context, ?int $entryId): array
    {
        /**
         * Fires after the entry (and payment) is persisted, before placeholders,
         * notifications, and confirmations.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - int $formId Form that was submitted
         * - array<string, mixed> $submissionData Sanitized submission values
         * - array<int, mixed> $formFields Fields for the form
         * - int|null $entryId Stored entry id, or null when entries are not stored
         * - Form $form Submitted form
         *
         * Example usage:
         * add_action('ivyforms/form/entry_persisted', function (
         *     $formId,
         *     $submissionData,
         *     $formFields,
         *     $entryId,
         *     $form
         * ) {
         *     // …
         * }, 10, 5);
         */
        do_action(
            'ivyforms/form/entry_persisted',
            $context['formId'],
            $context['submissionData'],
            $context['formFields'],
            $entryId,
            $context['form']
        );

        $placeholderData = $this->buildPlaceholderData(
            $context['formId'],
            $context['formFields'],
            $context['submissionData'],
            $entryId
        );
        $notificationsResult = $this->notificationService->processNotifications(
            $context['formId'],
            $context['submissionData'],
            $context['formFields'],
            $placeholderData['fieldData'],
            $placeholderData['generalData'],
            $this->mailerService,
            $context['fieldLabels'],
            $context['language']
        );
        $confirmationPayload = $this->confirmationService->sanitizeProcessedPayload(
            $this->confirmationService->processConfirmations(
                $context['formId'],
                $context['submissionData'],
                $context['formFields'],
                // The visitor sees file names: a recipient link does not belong on a public page.
                UploadedFileRecipientLink::nameStoredFilesInList($placeholderData['fieldData']),
                $placeholderData['generalData'],
                $context['fieldLabels'],
                $context['language']
            )
        );

        $confirmationPayload = ConfirmationPayloadFilter::apply(
            $confirmationPayload,
            $context['formId'],
            $context['submissionData'],
            $context['formFields'],
            $entryId
        );

        do_action(
            'ivyforms/form/after_submission',
            $context['formId'],
            $context['submissionData'],
            $context['formFields'],
            $entryId
        );

        return ['notifications' => $notificationsResult, 'confirmation' => $confirmationPayload];
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, mixed> $uploadedFiles
     * @param array<\IvyForms\Entity\Field\Field> $formFields
     *
     * @return array<string, mixed>
     */
    public function mergeUploadedFilesIntoValues(
        array $params,
        array $uploadedFiles,
        array $formFields
    ): array {
        return $this->submissionUploadService->mergeUploadedFilesIntoValues(
            $params,
            $uploadedFiles,
            $formFields
        );
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, mixed> $uploadedFiles
     *
     * @return array{
     *     formId: int,
     *     form: Form,
     *     formFields: array<int, mixed>,
     *     submissionData: array<string, mixed>,
     *     params: array<string, mixed>,
     *     fieldLabels: array<string, string>,
     *     language: string|null
     * }
     *
     * @throws InvalidArgumentException|NotFoundException|ForbiddenException|ValidationException
     */
    private function buildSubmissionContext(
        array $params,
        array $uploadedFiles,
        ?int $formIdOverride = null
    ): array {
        if ($formIdOverride !== null) {
            $params['formId'] = $formIdOverride;
        }

        if (empty($params) || !isset($params['values']) || !is_array($params['values'])) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_request_data']
            );
        }

        $formId = Sanitizer::sanitizeId((int) ($params['formId'] ?? 0));

        if ($formId <= 0) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_form_id']
            );
        }

        // A trashed form must be rejected before validation and before any entry row is written.
        $form = $this->formService->getActiveFormById($formId);
        $formFields = $this->fieldService->getAllFields($form->getId()) ?? [];
        $this->fieldService->validateFieldsType($formFields);

        $language = $this->submissionLanguageResolver->resolveFromParams($params);
        $fieldLabels = $this->submissionLanguageResolver->translateFieldLabels($formId, $formFields, $language);
        $this->submissionProtection->validateFormSubmission($params, $formFields);

        $params = $this->mergeUploadedFilesIntoValues($params, $uploadedFiles, $formFields);
        foreach (['sourceId', 'idempotencyKey', 'paymentMethodId', 'paymentIntentId', 'paypalOrderId'] as $key) {
            if (isset($params[$key])) {
                $params[$key] = sanitize_text_field((string) $params[$key]);
            }
        }
        $submissionData = Sanitizer::sanitizeFormSubmissionData($params, $formFields);

        /**
         * Allow add-ons to mutate sanitized submission values before validation
         * (e.g. Smart Logic "Set field value").
         *
         * @since 1.4.0
         *
         * Arguments:
         * - array $submissionData Field id => value
         * - array $formFields Form field entities
         * - int $formId Form id
         *
         * Example usage:
         * add_filter('ivyforms/form/filter_submission_data', function ($submissionData, $formFields, $formId) {
         *     return $submissionData;
         * }, 10, 3);
         *
         * @param array<string, mixed> $submissionData
         * @param array<int, mixed> $formFields
         * @param int $formId
         * @return array<string, mixed>
         */
        $sanitizedSubmissionData = $submissionData;
        $filteredSubmissionData = apply_filters(
            'ivyforms/form/filter_submission_data',
            $sanitizedSubmissionData,
            $formFields,
            $formId
        );

        $submissionData = is_array($filteredSubmissionData)
            ? $this->submissionUploadService->withSavedFileValuesOnly(
                $sanitizedSubmissionData,
                $filteredSubmissionData,
                $formFields
            )
            : $sanitizedSubmissionData;

        do_action('ivyforms/form/validate_submission', $submissionData, $formFields);

        return [
            'formId' => $formId,
            'form' => $form,
            'formFields' => $formFields,
            'submissionData' => $submissionData,
            'params' => $params,
            'fieldLabels' => $fieldLabels,
            'language' => $language,
        ];
    }

    /**
     * @param array{
     *     formId: int,
     *     form: Form,
     *     formFields: array<int, mixed>,
     *     submissionData: array<string, mixed>,
     *     params: array<string, mixed>,
     *     fieldLabels: array<string, string>,
     *     language: string|null
     * } $context
     *
     * @return array<string, mixed>|null
     */
    private function buildDuplicateResultIfNeeded(array $context): ?array
    {
        [$isDuplicate, $duplicateErrors] = $this->fieldDuplicateValidationService->checkDuplicateFieldValues(
            $context['formFields'],
            $context['submissionData'],
            $context['formId']
        );

        if (!$isDuplicate) {
            return null;
        }

        return [
            'success' => null,
            'entry' => ['stored' => false],
            'confirmation' => null,
            'is_duplicate' => true,
            'duplicate_errors' => $duplicateErrors,
        ];
    }

    /**
     * Store the submission as the add-on's partial entry and answer the visitor. Payment, the
     * entry-persist hooks, notifications and confirmations do not run until the add-on submits it.
     *
     * @param array{
     *     formId: int,
     *     form: Form,
     *     formFields: array<int, mixed>,
     *     submissionData: array<string, mixed>,
     *     params: array<string, mixed>,
     *     fieldLabels: array<string, string>,
     *     language: string|null
     * } $context
     *
     * @return array<string, mixed>
     */
    private function holdSubmission(array $context, string $lifecycleStatus): array
    {
        $entryId = $this->draftEntryService->holdEntry(
            $context['formId'],
            $context['params']['resumeToken'] ?? null,
            $context['formFields'],
            $context['submissionData'],
            $lifecycleStatus
        );
        // The release runs later, in another request: the spam check made now stays with the entry.
        $this->submissionProtection->rememberSpamCheck($entryId, (int) $context['formId']);

        SubmissionHold::announce($context, $entryId, $lifecycleStatus);

        $confirmationPayload = $this->confirmationService->sanitizeProcessedPayload(
            SubmissionHold::confirmationPayload(
                $context['formId'],
                $context['submissionData'],
                $context['formFields'],
                $entryId,
                $lifecycleStatus
            )
        );

        return $this->buildSuccessResult(
            ['stored' => true, 'id' => $entryId, 'held' => true],
            true,
            $confirmationPayload,
            []
        );
    }

    /**
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     *
     * @return array{stored: bool, id?: int}
     */
    private function storeEntryIfEnabled(
        Form $form,
        int $formId,
        array $formFields,
        array $submissionData,
        ?string $resumeToken
    ): array {
        if (!$form->isStoreEntries()) {
            // The form keeps no entries, so a resumed Save & Continue draft is deleted once it is submitted.
            $this->draftEntryService->deleteDraft($this->draftEntryService->findResumableDraft($formId, $resumeToken));

            return ['stored' => false];
        }

        // A resumed Save & Continue draft becomes this entry; otherwise a new entry is stored.
        return [
            'stored' => true,
            'id' => $this->draftEntryService->submitEntry($formId, $resumeToken, $formFields, $submissionData),
        ];
    }

    /**
     * @param int $formId
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     * @param int|null $entryId
     *
     * @return array{fieldData: array<string, mixed>, generalData: array<string, mixed>}
     */
    private function buildPlaceholderData(
        int $formId,
        array $formFields,
        array $submissionData,
        ?int $entryId
    ): array {
        return [
            'fieldData' => PlaceholderService::buildFieldData($formFields, $submissionData),
            'generalData' => PlaceholderService::buildFilteredGeneralData($formId, $entryId, $submissionData),
        ];
    }

    /**
     * @param array{stored: bool, id?: int, held?: bool} $entry
     * @param mixed $notificationsResult
     * @param array{message: string, result: array<string, mixed>|null} $confirmationPayload
     * @param array<string, mixed> $confirmationDetails What the page states under the confirmation,
     *        e.g. the subscription a payment started
     *
     * @return array<string, mixed>
     */
    private function buildSuccessResult(
        array $entry,
        $notificationsResult,
        array $confirmationPayload,
        array $confirmationDetails
    ): array {
        $result = [
            'success' => $notificationsResult,
            'entry' => $entry,
            'confirmation' => $confirmationPayload['message'],
            'confirmationResult' => $confirmationPayload['result'],
        ] + $confirmationDetails;

        /**
         * Filters the normalized submission response payload before it is returned to the client.
         *
         * @since 0.4.0
         *
         * @param array<string, mixed> $result Submission response payload.
         * @param array{stored: bool, id?: int, held?: bool} $entry Entry storage metadata; `held` when
         *        `ivyforms/form/hold_submission` held it as a partial entry.
         * @param mixed $notificationsResult Notification processing result.
         * @param array{message: string, result: array<string, mixed>|null} $confirmationPayload Confirmation payload.
         */
        $filtered = apply_filters(
            'ivyforms/form/submission_result',
            $result,
            $entry,
            $notificationsResult,
            $confirmationPayload
        );

        return $filtered;
    }

    /**
     * @param array<string, mixed> $paymentOutcome
     * @return array<string, mixed>|null
     */
    private function buildEarlyPaymentResult(array $paymentOutcome): ?array
    {
        $errorResponse = $paymentOutcome['errorResponse'] ?? null;
        if ($errorResponse instanceof WP_REST_Response) {
            return $this->normalizePaymentErrorResult($errorResponse);
        }

        if (empty($paymentOutcome['requiresAction'])) {
            return null;
        }

        return [
            'requires_action' => true,
            'client_secret' => $paymentOutcome['clientSecret'] ?? null,
            'payment_intent_id' => $paymentOutcome['paymentIntentId'] ?? null,
            'payment_method' => $paymentOutcome['paymentMethod'] ?? 'stripe',
            'success' => false,
        ];
    }

    /**
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     * @param array<string, mixed> $paymentOutcome
     * @param string|null $resumeToken Save & Continue token, sanitized by the controller
     * @return array<string, mixed>
     */
    private function persistEntryWithOrphanProtection(
        Form $form,
        array $formFields,
        array $submissionData,
        int $formId,
        array $paymentOutcome,
        ?string $resumeToken
    ): array {
        $transactionId = (string) ($paymentOutcome['paymentResult']['transactionId'] ?? '');
        if (
            $transactionId !== ''
            && $this->formSubmissionPaymentService->paymentAlreadyLinkedToEntry($transactionId)
        ) {
            return $this->normalizePaymentErrorResult(
                $this->formSubmissionPaymentService->duplicatePaymentErrorResponse()
            );
        }

        $entry = [];
        try {
            /**
             * Last gate right before the entry insert, after any charge. A listener rejects the
             * submission only by throwing ValidationException (e.g. an entry limit re-checked under
             * a lock); a normal return lets the entry be stored.
             *
             * @param int $formId
             * @param array<string, mixed> $submissionData
             * @param array<int, mixed> $formFields
             * @param Form $form
             */
            do_action('ivyforms/form/before_entry_persist', $formId, $submissionData, $formFields, $form);

            $entry = $this->storeEntryIfEnabled($form, $formId, $formFields, $submissionData, $resumeToken);
        } catch (ValidationException $exception) {
            // Rejected at insert time: keep the listener's message; a charge already taken is orphaned.
            $this->recordOrphanedPaymentSafely($formId, $paymentOutcome);

            throw $exception;
        } catch (\Throwable $exception) {
            $this->logPersistFailure('entry', $exception);
            $this->recordOrphanedPaymentSafely($formId, $paymentOutcome);

            return $this->orphanedPaymentResult();
        } finally {
            /**
             * Right after the entry insert, also when it failed or was rejected. Pairs with
             * `ivyforms/form/before_entry_persist`, e.g. to release a lock.
             *
             * @param int $formId
             * @param int $entryId The stored entry, or 0 when nothing was stored.
             */
            do_action('ivyforms/form/after_entry_persist', $formId, (int) ($entry['id'] ?? 0));
        }

        if (!empty($entry['stored']) && empty($entry['id']) && $paymentOutcome['paymentResult'] !== null) {
            $this->recordOrphanedPaymentSafely($formId, $paymentOutcome);

            return $this->orphanedPaymentResult();
        }

        return $entry;
    }

    /**
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $paymentOutcome
     * @return array<string, mixed>|null
     */
    private function persistPaymentWithOrphanProtection(
        array $entry,
        int $formId,
        array $paymentOutcome
    ): ?array {
        try {
            $recorded = $this->formSubmissionPaymentService->recordSubmissionPayment(
                (int) ($entry['id'] ?? 0),
                $formId,
                $paymentOutcome
            );
        } catch (\Throwable $exception) {
            $this->logPersistFailure('payment', $exception);
            $this->rollbackEntryIfNeeded($entry);
            $this->recordOrphanedPaymentSafely($formId, $paymentOutcome);

            return $this->orphanedPaymentResult();
        }

        if ($recorded) {
            return null;
        }

        $this->rollbackEntryIfNeeded($entry);

        return $this->normalizePaymentErrorResult(
            $this->formSubmissionPaymentService->duplicatePaymentErrorResponse()
        );
    }

    /**
     * @param array<string, mixed> $paymentOutcome
     */
    private function recordOrphanedPaymentSafely(int $formId, array $paymentOutcome): void
    {
        try {
            $this->formSubmissionPaymentService->recordOrphanedPayment($formId, $paymentOutcome);
        } catch (\Throwable $exception) {
            $this->logPersistFailure('orphaned payment', $exception);
        }
    }

    private function logPersistFailure(string $stage, \Throwable $exception): void
    {
        error_log(sprintf(
            '[IvyForms] Failed to persist %s after payment: %s in %s:%d',
            $stage,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function orphanedPaymentResult(): array
    {
        return $this->normalizePaymentErrorResult(new WP_REST_Response([
            'message' => BackendStrings::getPaymentStrings()['payment_failed'],
            'data' => [
                'success' => false,
                'payment_error' => true,
            ],
        ], 200));
    }

    /**
     * @param array{stored: bool, id?: int} $entry
     */
    private function rollbackEntryIfNeeded(array $entry): void
    {
        if (empty($entry['stored']) || empty($entry['id'])) {
            return;
        }

        $entryId = (int) $entry['id'];
        $this->entryService->getDeletionManager()->deleteEntryFieldsByEntryIds([$entryId]);
        $this->entryService->getDeletionManager()->deleteEntry($entryId);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizePaymentErrorResult(WP_REST_Response $errorResponse): array
    {
        $payload = $errorResponse->get_data();
        $payload = is_array($payload) ? $payload : [];

        return [
            'payment_error' => true,
            'message' => (string) (
                $payload['message'] ?? BackendStrings::getPaymentStrings()['payment_failed']
            ),
            'success' => false,
            'entry' => ['stored' => false],
            'confirmation' => null,
        ];
    }
}
