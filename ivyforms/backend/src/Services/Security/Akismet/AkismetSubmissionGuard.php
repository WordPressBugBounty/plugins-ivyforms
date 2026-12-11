<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Security\Akismet;

use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Common\Helpers\EntryHelper;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Entity\Form\Form;
use IvyForms\Factory\Entry\EntryFactory;
use IvyForms\Repository\Entry\SpamEntryRepositoryInterface;
use IvyForms\Services\Confirmation\ConfirmationService;
use IvyForms\Services\Entry\DraftEntryService;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Payment\PaymentMethodFieldConfig;
use IvyForms\Services\Placeholder\PlaceholderService;
use IvyForms\Services\Submission\RefusedSubmissionUploads;
use IvyForms\Services\Submission\SubmissionUploadService;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Form\FormSettings;

/**
 * Checks a form submission with Akismet before it is charged, stored, emailed or passed to
 * integrations.
 *
 * It fails open: when Akismet cannot be asked or gives no clear answer, the submission is treated
 * as not checked and goes through. The only exception thrown here is the rejection of spam.
 */
class AkismetSubmissionGuard
{
    private AkismetSettingsStore $akismetSettingsStore;
    private AkismetCommentBuilder $akismetCommentBuilder;
    private AkismetApiClient $akismetApiClient;
    private SpamEntryRepositoryInterface $spamEntryRepository;
    private EntryService $entryService;
    private ConfirmationService $confirmationService;
    private DraftEntryService $draftEntryService;
    private SubmissionUploadService $submissionUploadService;

    /** The check made for the submission being processed, until its entry is stored. */
    private ?AkismetCheckResult $lastCheck = null;

    public function __construct(
        AkismetSettingsStore $akismetSettingsStore,
        AkismetCommentBuilder $akismetCommentBuilder,
        AkismetApiClient $akismetApiClient,
        SpamEntryRepositoryInterface $spamEntryRepository,
        EntryService $entryService,
        ConfirmationService $confirmationService,
        DraftEntryService $draftEntryService,
        SubmissionUploadService $submissionUploadService
    ) {
        $this->akismetSettingsStore = $akismetSettingsStore;
        $this->akismetCommentBuilder = $akismetCommentBuilder;
        $this->akismetApiClient = $akismetApiClient;
        $this->spamEntryRepository = $spamEntryRepository;
        $this->entryService = $entryService;
        $this->confirmationService = $confirmationService;
        $this->draftEntryService = $draftEntryService;
        $this->submissionUploadService = $submissionUploadService;
    }

    /**
     * Screen a submission before it is held, charged or stored.
     *
     * @param array<string, mixed> $context The submission context built by FormSubmissionService.
     * @param object|null $paymentField The form's payment method field, if it has one.
     * @param bool $held Whether an add-on holds the submission as a partial entry. A held
     *     submission takes no payment, so it is checked like a form without a payment field.
     *
     * @return array<string, mixed>|null The result that ends a spam submission, or null to go on.
     *
     * @throws ValidationException When the form rejects spam.
     * @throws \Throwable When the spam entry cannot be stored.
     */
    public function stopSpam(array $context, ?object $paymentField, bool $held): ?array
    {
        $this->lastCheck = $this->checkSubmission($context, $held ? null : $paymentField);

        return $this->lastCheck->isSpam() ? $this->processSpamSubmission($context, $this->lastCheck) : null;
    }

    /**
     * Screen a submission of a payment form after the payment step, when nothing was charged (a
     * zero total). {@see self::stopSpam()} left it unchecked as a paying one; without a charge it
     * is a plain submission, and nobody is refused or shown a success for money that was taken.
     *
     * @param array<string, mixed> $context The submission context built by FormSubmissionService.
     * @param array<string, mixed> $paymentOutcome From FormSubmissionPaymentService::processWhenRequired().
     *
     * @return array<string, mixed>|null The result that ends a spam submission, or null to go on.
     *
     * @throws ValidationException When the form rejects spam.
     * @throws \Throwable When the spam entry cannot be stored.
     */
    public function stopUnchargedSpam(array $context, array $paymentOutcome): ?array
    {
        if (empty($paymentOutcome['paymentResult']['skipped'])) {
            return null;
        }

        $this->lastCheck = $this->check($context['form'], $context['formFields'], $context['submissionData']);

        return $this->lastCheck->isSpam() ? $this->processSpamSubmission($context, $this->lastCheck) : null;
    }

    /**
     * Keep the body of the check made for this submission with its stored (or held) entry.
     */
    public function rememberLastCheck(int $entryId, int $formId): void
    {
        $lastCheck = $this->lastCheck;
        $this->lastCheck = null;
        if ($lastCheck !== null) {
            $this->rememberCheck($entryId, $formId, $lastCheck);
        }
    }

    /**
     * Check a submission that is being processed. A submission that pays is not checked here, so a
     * buyer is never refused and never shown a success that was not charged; one that ends up
     * charging nothing is checked by {@see self::stopUnchargedSpam()}.
     *
     * @param array<string, mixed> $context The submission context built by FormSubmissionService.
     * @param object|null $paymentField The form's payment method field, if it has one.
     */
    public function checkSubmission(array $context, ?object $paymentField): AkismetCheckResult
    {
        if (PaymentMethodFieldConfig::submissionPays($paymentField, $context['params'])) {
            return AkismetCheckResult::notChecked();
        }

        return $this->check($context['form'], $context['formFields'], $context['submissionData']);
    }

    /**
     * @param array<int, object> $formFields Form fields in display order.
     * @param array<int|string, mixed> $submissionData Sanitized values keyed by field id.
     */
    public function check(Form $form, array $formFields, array $submissionData): AkismetCheckResult
    {
        try {
            if (!$this->isEnabledFor($form)) {
                return AkismetCheckResult::notChecked();
            }

            $commentFields = $this->akismetCommentBuilder->buildForSubmission($form, $formFields, $submissionData);
            $verdict = $this->akismetApiClient->commentCheck($this->akismetSettingsStore->getApiKey(), $commentFields);
        } catch (\Throwable $exception) {
            error_log('[IvyForms] Akismet check failed: ' . $exception->getMessage());

            return AkismetCheckResult::notChecked();
        }

        if ($verdict === AkismetApiClient::VERDICT_INVALID_KEY) {
            $this->markKeyInvalid();

            return AkismetCheckResult::notChecked();
        }

        // The body tells Akismet about a site manager, which answers `false` for them; this holds
        // even if it ever does not.
        if ($verdict === AkismetApiClient::VERDICT_SPAM && !$this->currentUserManagesSite()) {
            return AkismetCheckResult::spam($commentFields);
        }

        if ($verdict === AkismetApiClient::VERDICT_SPAM) {
            return AkismetCheckResult::ham($commentFields);
        }

        return $verdict === AkismetApiClient::VERDICT_HAM
            ? AkismetCheckResult::ham($commentFields)
            : AkismetCheckResult::notChecked();
    }

    /**
     * Finish a submission Akismet marked as spam. Rejected, it stores nothing, the files its
     * request uploaded are removed, and the visitor gets a fixed error. Saved, it becomes a spam
     * entry and the visitor sees the usual confirmation.
     * Either way there is no payment, no notification and no `ivyforms/form/after_submission`.
     *
     * @param array{
     *     formId: int,
     *     form: Form,
     *     formFields: array<int, mixed>,
     *     submissionData: array<string, mixed>,
     *     fieldLabels: array<string, string>,
     *     language: string|null
     * } $context The submission context built by FormSubmissionService.
     *
     * @return array<string, mixed> The same result shape as a stored submission.
     *
     * @throws ValidationException When the form rejects spam.
     * @throws \Throwable When the spam entry cannot be stored.
     */
    public function processSpamSubmission(array $context, AkismetCheckResult $akismetCheckResult): array
    {
        if ($this->rejectsSpam($context['form'])) {
            $this->recordRejectedSubmission($context['formId']);
            $this->discardRejectedUploads();

            $exception = new ValidationException(
                BackendStrings::getExceptionStrings()['akismet_submission_rejected']
            );
            $exception->setErrorCode('akismet_spam');

            throw $exception;
        }

        $entryId = $this->storeSpamEntry($context);
        $this->rememberCheck($entryId, (int) $context['formId'], $akismetCheckResult);

        $confirmationPayload = $this->confirmationService->sanitizeProcessedPayload(
            $this->confirmationService->processConfirmations(
                $context['formId'],
                $context['submissionData'],
                $context['formFields'],
                PlaceholderService::buildFieldData($context['formFields'], $context['submissionData']),
                PlaceholderService::buildGeneralData($entryId, $context['submissionData']),
                $context['fieldLabels'],
                $context['language']
            )
        );

        return [
            'success'            => true,
            'entry'              => ['stored' => true, 'id' => $entryId],
            'confirmation'       => $confirmationPayload['message'],
            'confirmationResult' => $confirmationPayload['result'],
        ];
    }

    /**
     * Store the submission as a spam entry. A resumed Save & Continue draft becomes that entry, as
     * it becomes the entry of a clean submission, so no draft is left behind next to it.
     *
     * @param array<string, mixed> $context The submission context built by FormSubmissionService.
     */
    private function storeSpamEntry(array $context): int
    {
        $formId = (int) $context['formId'];
        $resumeToken = $context['params']['resumeToken'] ?? null;
        $resumeToken = is_string($resumeToken) ? $resumeToken : null;
        if ($this->draftEntryService->findResumableDraft($formId, $resumeToken) !== null) {
            $entryId = $this->draftEntryService->submitEntry(
                $formId,
                $resumeToken,
                $context['formFields'],
                $context['submissionData']
            );
            $this->entryService->getEntryManager()->updateEntryStatus($entryId, Entry::STATUS_SPAM);

            return $entryId;
        }

        $entryData = EntryHelper::buildEntryData($formId);
        $entryData['status'] = Entry::STATUS_SPAM;
        $entryId = $this->entryService->getEntryManager()->createEntry(EntryFactory::create($entryData));
        $this->entryService->getEntryFieldManager()->addEntryFields(
            $context['formFields'],
            $entryId,
            $context['submissionData']
        );

        return $entryId;
    }

    /**
     * Whether spam of this form is rejected instead of saved. A form that stores no entries has
     * nowhere to save spam, so it rejects whatever action is saved on it.
     */
    public function rejectsSpam(Form $form): bool
    {
        return !$form->isStoreEntries() || $form->getAkismetAction() === FormSettings::AKISMET_ACTION_REJECT;
    }

    /**
     * Count a rejected spam submission. Only the count is kept, nothing of the submission.
     */
    public function recordRejectedSubmission(int $formId): void
    {
        try {
            $this->akismetSettingsStore->incrementRejectCount($formId);
        } catch (\Throwable $exception) {
            error_log('[IvyForms] Akismet rejection count failed: ' . $exception->getMessage());
        }
    }

    /**
     * A rejected submission is not stored, so nothing will point at the files its request
     * uploaded: they are removed. A failure here never changes the rejection.
     */
    private function discardRejectedUploads(): void
    {
        try {
            RefusedSubmissionUploads::delete($this->submissionUploadService->getSavedUrls());
        } catch (\Throwable $exception) {
            error_log('[IvyForms] Akismet: uploads of a rejected submission stayed: ' . $exception->getMessage());
        }
    }

    /**
     * Keep the check body with the stored entry, so a later spam or ham report can replay it. A
     * form that does not store the visitor's IP address keeps the body without it too.
     */
    public function rememberCheck(int $entryId, int $formId, AkismetCheckResult $akismetCheckResult): void
    {
        $commentFields = $akismetCheckResult->getCommentFields();
        if ($entryId <= 0 || $commentFields === null) {
            return;
        }

        try {
            if ($this->entryService->getEntryManager()->formDoesNotStoreIp($formId)) {
                unset($commentFields['user_ip']);
            }

            $this->spamEntryRepository->saveAkismetRequest($entryId, $commentFields);
        } catch (\Throwable $exception) {
            error_log('[IvyForms] Akismet check body was not saved: ' . $exception->getMessage());
        }
    }

    private function currentUserManagesSite(): bool
    {
        return is_user_logged_in()
            && (current_user_can('manage_options') || (is_multisite() && is_super_admin()));
    }

    private function markKeyInvalid(): void
    {
        try {
            $this->akismetSettingsStore->markKeyInvalid();
        } catch (\Throwable $exception) {
            error_log('[IvyForms] Akismet key status was not updated: ' . $exception->getMessage());
        }
    }

    private function isEnabledFor(Form $form): bool
    {
        if (!$this->akismetSettingsStore->isUsable()) {
            return false;
        }

        /**
         * Filters whether a form's submissions are checked with Akismet.
         *
         * Returning false skips the check even when the form has it turned on. Returning true
         * turns it on for the form, but never without a valid API key.
         *
         * @since 1.7.0
         *
         * @param bool $akismetEnabled The form's "Akismet anti-spam" setting.
         * @param Form $form           The submitted form.
         */
        return (bool) apply_filters('ivyforms/akismet/is_enabled', $form->isAkismetEnabled(), $form);
    }
}
