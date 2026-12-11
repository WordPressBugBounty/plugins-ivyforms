<?php

namespace IvyForms\Services\Form;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Entity\Form\Form;
use IvyForms\Factory\Form\FormFactory;
use IvyForms\Repository\Form\FormRepositoryInterface;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Form\PrivacySettings;

/**
 * Class FormService
 *
 * @package IvyForms\Services\Form
 *
 * @SuppressWarnings(PHPMD)
 */
class FormService
{
    private FormRepositoryInterface $formRepository;

    // Constructor injection for the FormRepository via PHP-DI
    public function __construct(FormRepositoryInterface $formRepository)
    {
        $this->formRepository = $formRepository;
    }

    /**
     * Get all forms from the repository.
     *
     * @return mixed[]|null
     */
    public function getAllForms(): ?array
    {
        return $this->formRepository->getAll();
    }

    /**
     * @return list<int>
     */
    public function getAllFormIds(): array
    {
        return $this->formRepository->getAllIds();
    }

    /**
     * Create a new form.
     *
     * @param Form $formData
     *
     * @return int Form ID
     */
    public function createForm(Form $formData): int
    {
        // Create form via repository and return new form ID
        return $this->formRepository->add($formData);
    }

    /**
     * Get a specific form by its ID.
     *
     * @param int $formId
     *
     * @return object FormEntity
     *
     * @throws NotFoundException If the form is not found
     */
    public function getFormById(int $formId): object
    {
        $form = $this->formRepository->getById($formId);

        if (!$form) {
            throw new NotFoundException(
                BackendStrings::getExceptionStrings()['form_not_found']
            );
        }

        return $form;
    }

    /**
     * Get a form that is not in Trash. Every path that opens, renders, submits or edits
     * a single form goes through here; restore and permanent delete keep getFormById().
     *
     * @param int $formId
     *
     * @return object FormEntity
     *
     * @throws NotFoundException If the form is missing or trashed
     */
    public function getActiveFormById(int $formId): object
    {
        $form = $this->getFormById($formId);

        // While Trash is off a stamped form is just a form, the same as in every list.
        if (TrashQueryHelper::isTrashEnabled() && method_exists($form, 'isTrashed') && $form->isTrashed()) {
            throw new NotFoundException(
                BackendStrings::getExceptionStrings()['form_not_found']
            );
        }

        return $form;
    }

    /**
     * Whether the form exists and sits in Trash. Always false while Trash is off, and for a form
     * that no longer exists (its orphaned entries stay readable, as before).
     *
     * @param int $formId
     * @return bool
     */
    public function isFormTrashed(int $formId): bool
    {
        if (!TrashQueryHelper::isTrashEnabled()) {
            return false;
        }

        try {
            $form = $this->getFormById($formId);
        } catch (NotFoundException $exception) {
            unset($exception);

            return false;
        }

        return method_exists($form, 'isTrashed') && $form->isTrashed();
    }

    /**
     * Refuses a change to what hangs off a form in Trash (notifications, confirmations, Slack feeds,
     * Google Sheets integrations): like the form itself, it stays read-only until Restore.
     * No-op while Trash is off and for an id of no form.
     *
     * @param int $formId
     * @return void
     * @throws NotFoundException
     */
    public function assertFormNotTrashed(int $formId): void
    {
        if ($formId > 0 && $this->isFormTrashed($formId)) {
            throw new NotFoundException(
                BackendStrings::getExceptionStrings()['form_not_found']
            );
        }
    }

    /**
     * Update an existing form.
     *
     * @param int $formId
     * @param Form $formData
     *
     * @return bool
     *
     */
    /**
     * @param bool $keepStoredPrivacySettings The save leaves the privacy settings alone
     *        ({@see FormRepositoryInterface::updateKeepingPrivacySettings()})
     */
    public function updateForm(int $formId, Form $formData, bool $keepStoredPrivacySettings = false): bool
    {
        return $keepStoredPrivacySettings
            ? $this->formRepository->updateKeepingPrivacySettings($formId, $formData)
            : $this->formRepository->update($formId, $formData);
    }

    /**
     * Update form from params and return tuple [formId, form]
     *
     * @param array<string,mixed> $params
     * @param bool $keepStoredPrivacySettings The save leaves the privacy settings alone
     * @return array{0:int,1:Form}
     * @throws QueryExecutionException|ValidationException
     */
    public function updateFormOrFail(array $params, bool $keepStoredPrivacySettings = false): array
    {
        $form = FormFactory::create($params);
        $formId = $form->getId();
        $this->validateBeforePersist($params, $formId);
        $this->updateForm($formId, $form, $keepStoredPrivacySettings);
        if (!$form->getId()) {
            throw new QueryExecutionException(BackendStrings::getAllFormsStrings()['failed_to_update_form'] . '.');
        }
        return [$formId, $form];
    }

    /**
     * Let extensions reject a form write before the repository runs.
     *
     * Listeners throw ValidationException; callers already map that to the save error response.
     *
     * @param array<string, mixed> $sanitizedFormData
     * @param int|null $formId Null when the form row does not exist yet.
     *
     * @return void
     */
    private function validateBeforePersist(array $sanitizedFormData, ?int $formId): void
    {
        /**
         * Fires immediately before a form row is inserted or updated.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - array<string, mixed> $sanitizedFormData Sanitized form payload
         * - int|null $formId Existing form id, or null on create
         *
         * Example usage:
         * add_action('ivyforms/form/validate_before_persist', function ($sanitizedFormData, $formId) {
         *     // throw new ValidationException('…');
         * }, 10, 2);
         */
        do_action('ivyforms/form/validate_before_persist', $sanitizedFormData, $formId);
    }

    /**
     * Preserve the persisted formType and subscription settings when the caller omits them, so
     * a partial update (e.g. settings/name change) cannot silently demote the form's type or
     * turn its subscription off.
     *
     * @param array<string,mixed> $rawParams Request payload to be sanitized.
     * @param int $formId Form id resolved from the route (URL placeholder).
     * @return array<string,mixed>
     * @throws NotFoundException
     */
    public function withPreservedFormType(array $rawParams, int $formId): array
    {
        $needsFormType = !array_key_exists('formType', $rawParams);
        $needsTemplateCategory = !array_key_exists('templateCategory', $rawParams);
        // A save that leaves the subscription settings out (an older admin screen, an API call)
        // must not read as "subscription off".
        $needsSubscription = !is_array($rawParams['paymentSettings']['subscription'] ?? null);

        if (!$needsFormType && !$needsTemplateCategory && !$needsSubscription) {
            return $rawParams;
        }

        if ($formId <= 0) {
            return $rawParams;
        }

        $existing = $this->getActiveFormById($formId);

        if ($needsFormType && method_exists($existing, 'getFormType')) {
            $rawParams['formType'] = $existing->getFormType();
        }

        if ($needsTemplateCategory && method_exists($existing, 'getTemplateCategory')) {
            $rawParams['templateCategory'] = $existing->getTemplateCategory();
        }

        if ($needsSubscription && $existing instanceof Form) {
            $paymentSettings = is_array($rawParams['paymentSettings'] ?? null) ? $rawParams['paymentSettings'] : [];
            $paymentSettings['subscription'] = $existing->getPaymentSettings()->getSubscription()->toArray();
            $rawParams['paymentSettings'] = $paymentSettings;
        }

        return $rawParams;
    }

    /**
     * Update the starred field of a form.
     *
     * @param int $formId
     * @param mixed $value
     *
     * @return bool
     * @throws NotFoundException If the form is missing or trashed
     */
    public function updateFormStarred(int $formId, $value): bool
    {
        $this->assertActiveForm($formId);

        return $this->formRepository->updateFormStarred($formId, $value);
    }

    /**
     * Update the published status of a form.
     *
     * Fires the same pre-persist hook as a full save, without the form's fields.
     * Listeners that need the current fields load them from storage.
     *
     * @param int $formId
     * @param mixed $value
     *
     * @return bool
     * @throws NotFoundException If the form is missing or trashed
     * @throws ValidationException
     */
    public function updateFormStatus(int $formId, $value): bool
    {
        $this->assertActiveForm($formId);
        $this->validateBeforePersist(
            [
                'id' => $formId,
                'published' => (bool) $value,
            ],
            $formId
        );

        return $this->formRepository->updateFormStatus($formId, $value);
    }

    /**
     * Permanently delete a form row by its ID. Moving a form to Trash is FormTrashService.
     *
     * @param int $formId
     *
     * @return int
     */
    public function deleteForm(int $formId): int
    {
        /**
         * Fires before a form row is permanently removed. Not fired when a form is only
         * moved to Trash, so listeners (e.g. Google Sheets cleanup) can safely tear down
         * linked resources.
         *
         * @param int $formId The ID of the form being deleted.
         */
        do_action('ivyforms/form/before_delete', $formId);

        return $this->formRepository->delete($formId);
    }

    /**
     * Permanently delete multiple form rows by their IDs.
     *
     * @param array<int> $formIds
     *
     * @return int Number of deleted forms
     */
    public function deleteForms(array $formIds): int
    {
        foreach ($formIds as $formId) {
            /**
             * Fires before a form row is permanently removed. See deleteForm().
             *
             * @param int $formId The ID of the form being deleted.
             */
            do_action('ivyforms/form/before_delete', (int) $formId);
        }

        return $this->formRepository->deleteMany($formIds);
    }

    /**
     * Duplicate a form by its ID.
     *
     * @param int $formId
     *
     * @return int New form ID
     *
     * @throws NotFoundException|ValidationException
     * @throws QueryExecutionException
     */
    public function duplicateForm(int $formId): int
    {
        // Retrieve the original form
        $originalForm = $this->getActiveFormById($formId);

        // Duplicate the form's parameters, excluding the ID
        /** @var array<string, mixed> $newFormData */
        $newFormData = $originalForm->toArray();
        unset($newFormData['id']);
        // Like an imported form, a copy starts with automatic deletion off: turning it on takes
        // its own confirmation and the permission to delete entries.
        $newFormData['privacySettings'] = PrivacySettings::withDeletionOff($newFormData['privacySettings'] ?? null);
        $newFormData['name'] .= ' (Copy)';
        $newFormId = $this->createForm(FormFactory::create($newFormData));

        if (!$newFormId) {
            throw new QueryExecutionException(BackendStrings::getAllFormsStrings()['failed_to_duplicate_form']);
        }

        return $newFormId;
    }

    /**
     * Check if a form exists by its ID.
     *
     * @param int $formId
     *
     * @return bool
     */
    public function formExists(int $formId): bool
    {
        return $this->formRepository->exists($formId);
    }

    /**
     * Availability status per form for the All Forms list, set by add-ons (Pro form scheduling).
     * The server decides the status; lite only shows it. Unknown statuses and ids are dropped.
     *
     * @param array<int, array<string, mixed>> $formRows Form rows already loaded for the list page
     * @return array<int, string> Form id => `not_open_yet`, `closed` or `limit_reached`
     */
    public function getListAvailabilityStatuses(array $formRows): array
    {
        $formIds = array_map('intval', array_column($formRows, 'id'));
        $forms = [];
        foreach ($formRows as $row) {
            try {
                $forms[(int) $row['id']] = FormFactory::create($row);
            } catch (ValidationException $e) {
                // The add-on loads this form itself.
                continue;
            }
        }

        /**
         * @param array<int, string> $statuses Form id => status
         * @param int[] $formIds Forms on the current list page
         * @param array<int, Form> $forms Form id => form built from the list rows, so add-ons don't load them again
         */
        $statuses = apply_filters('ivyforms/forms/list_availability_statuses', [], $formIds, $forms);
        if (!is_array($statuses)) {
            return [];
        }

        $allowed = ['not_open_yet', 'closed', 'limit_reached'];
        $sanitized = [];
        foreach ($statuses as $formId => $status) {
            if (in_array((int) $formId, $formIds, true) && in_array($status, $allowed, true)) {
                $sanitized[(int) $formId] = $status;
            }
        }

        return $sanitized;
    }

    /**
     * Search for forms based on parameters.
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     */
    public function searchForms(array $params): array
    {
        return $this->formRepository->search($params);
    }

    /**
     * Get the count of form filters.
     *
     * @param bool $shouldGetCount
     * @param array<string, mixed>|null $params
     *
     * @return array<mixed>
     */
    public function getFilterCount(bool $shouldGetCount, ?array $params = null): array
    {
        if ($shouldGetCount) {
            return $this->formRepository->getFilterCount($params);
        }
        return [];
    }

    /**
     * Bulk update a column for multiple forms.
     *
     * @param string $column Column name to update
     * @param mixed $value Value to set
     * @param array<int> $ids Array of form IDs
     * @return int Number of updated forms
     */
    public function bulkUpdateColumn(string $column, $value, array $ids): int
    {
        return $this->formRepository->bulkUpdateColumn($column, $value, $ids);
    }

    /**
     * Cheaper than loading the form: one COUNT that already treats a trashed form as missing.
     *
     * @throws NotFoundException If the form is missing or trashed
     * @throws QueryExecutionException
     */
    private function assertActiveForm(int $formId): void
    {
        if (!$this->formRepository->exists($formId)) {
            throw new NotFoundException(
                BackendStrings::getExceptionStrings()['form_not_found']
            );
        }
    }
}
