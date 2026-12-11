<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Features\Features;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Repository\Entry\EntryRepositoryInterface;
use IvyForms\Repository\Form\FormRepositoryInterface;
use IvyForms\Repository\Payment\PaymentRepositoryInterface;
use IvyForms\Services\Field\FieldService;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Form\PrivacySettings;

/**
 * IvyForms entries in the WordPress personal data tools (Tools > Export Personal Data and
 * Erase Personal Data).
 *
 * A form takes part when its Privacy settings include it and name one of its Email fields: the
 * submitted entries whose value in that field is the requester's email address are that person's.
 * Export lists them with the data the form chose; erase deletes them for good on the Delete
 * permanently path, so their uploaded files go with them and `ivyforms/entry/before_delete`
 * fires. Entries with a payment record are kept, as records the site may have to keep, and
 * reported as retained. Entries in Trash, and entries of a form in Trash, count too. Save &
 * Continue drafts are left to the add-on that keeps them.
 *
 * Only entries are in scope. What other features made from an entry, such as a post created
 * from it (Pro moves that post to Trash with the entry only if its form says so), or an email
 * already sent, is site content outside the entries and is not erased here.
 */
class EntryPersonalDataService
{
    public const FEATURE_FLAG = PrivacySettings::PERSONAL_DATA_FEATURE_FLAG;

    /** Key of the exporter and the eraser, and the group of the exported items. */
    public const TOOL_ID = 'ivyforms-entries';

    /** Entries per export page and per erase batch. */
    public const PAGE_SIZE = 20;

    /** Field types whose stored value is not the person's answer (a password is kept as a hash). */
    private const SKIPPED_FIELD_TYPES = ['password'];

    private FormRepositoryInterface $formRepository;
    private EntryRepositoryInterface $entryRepository;
    private FieldService $fieldService;
    private EntryService $entryService;
    private PaymentRepositoryInterface $paymentRepository;

    public function __construct(
        FormRepositoryInterface $formRepository,
        EntryRepositoryInterface $entryRepository,
        FieldService $fieldService,
        EntryService $entryService,
        PaymentRepositoryInterface $paymentRepository
    ) {
        $this->formRepository = $formRepository;
        $this->entryRepository = $entryRepository;
        $this->fieldService = $fieldService;
        $this->entryService = $entryService;
        $this->paymentRepository = $paymentRepository;
    }

    public static function isEnabled(): bool
    {
        return Features::enabled(self::FEATURE_FLAG);
    }

    /**
     * One page of the person's entries, in the shape WordPress expects from an exporter.
     *
     * @param int $page 1-based, as WordPress counts the pages
     * @return array{data: list<array<string, mixed>>, done: bool}
     * @throws QueryExecutionException
     */
    public function export(string $email, int $page): array
    {
        $forms = $this->getIncludedForms();
        $entryIds = $this->findEntryIds($forms, $email, (max(1, $page) - 1) * self::PAGE_SIZE);

        $items = [];
        foreach ($entryIds as $entryId) {
            $entry = $this->entryRepository->getById($entryId);
            if ($entry instanceof Entry && isset($forms[$entry->getFormId()])) {
                $items[] = $this->exportItem($entry, $forms[$entry->getFormId()]);
            }
        }

        return ['data' => $items, 'done' => count($entryIds) < self::PAGE_SIZE];
    }

    /**
     * Delete the person's entries for good, in the shape WordPress expects from an eraser.
     *
     * Deleted entries drop out of the search and kept ones (with a payment record) stay first, so
     * every batch reads past the kept ones. Batches run until none is left or the time budget is
     * spent; WordPress then calls again while not done, and the call that finishes reports every
     * kept entry. Nothing is deleted while uploaded files cannot be removed, so no file is left
     * behind.
     *
     * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
     * @throws QueryExecutionException
     */
    public function erase(string $email): array
    {
        $forms = $this->getIncludedForms();
        $strings = BackendStrings::getEntriesStrings();

        $entryIds = $this->findEntryIds($forms, $email, 0);
        if ($entryIds !== [] && !EntryRetentionService::canRemoveUploadedFiles()) {
            return self::eraseResult(0, true, [$strings['personal_data_files_locked']], true);
        }

        $deadline = TrashQueryHelper::deleteDeadline();
        $removed = 0;
        $kept = 0;
        while ($entryIds !== []) {
            $erasableIds = array_values(array_diff(
                $entryIds,
                $this->paymentRepository->getEntryIdsWithPayments($entryIds)
            ));
            $kept += count($entryIds) - count($erasableIds);
            $deleted = $erasableIds !== [] ? $this->deleteEntries($erasableIds) : 0;
            $removed += $deleted;

            // Entries that stay would come back as the same ids, so the request ends here.
            if ($deleted < count($erasableIds)) {
                $messages = EntryPersonalDataText::eraseMessages(
                    $removed,
                    $kept,
                    $strings['personal_data_erase_failed']
                );

                return self::eraseResult($removed, true, $messages, true);
            }

            if (count($entryIds) < self::PAGE_SIZE || microtime(true) >= $deadline) {
                break;
            }

            $entryIds = $this->findEntryIds($forms, $email, $kept);
        }

        $done = count($entryIds) < self::PAGE_SIZE;
        // A call cut short reads the kept entries again next time, so only the last one counts them.
        $messages = EntryPersonalDataText::eraseMessages($removed, $done ? $kept : 0);

        return self::eraseResult($removed, $kept > 0, $messages, $done);
    }

    /**
     * Forms that take part in personal data requests, with the field that identifies the person.
     *
     * @return array<int, array{name: string, emailFieldId: int, settings: PrivacySettings}> By form id
     * @throws QueryExecutionException
     */
    private function getIncludedForms(): array
    {
        // The exact text json_encode() writes for the setting when it is on.
        $settingsByFormId = $this->formRepository->getSettingsContaining(
            '"' . PrivacySettings::KEY_PERSONAL_DATA_REQUESTS . '":true'
        );

        $forms = [];
        foreach ($settingsByFormId as $formId => $settingsJson) {
            $settings = json_decode($settingsJson, true);
            $privacySettings = new PrivacySettings(
                is_array($settings) && is_array($settings['privacySettings'] ?? null)
                    ? $settings['privacySettings']
                    : null
            );
            if (!$privacySettings->isPersonalDataRequests()) {
                continue;
            }

            $emailFieldId = $this->findEmailFieldId($formId, $privacySettings->getPersonalDataEmailField());
            if ($emailFieldId > 0) {
                $forms[$formId] = ['name' => '', 'emailFieldId' => $emailFieldId, 'settings' => $privacySettings];
            }
        }

        foreach ($this->formRepository->getNamesByIds(array_keys($forms)) as $formId => $name) {
            if (isset($forms[(int) $formId])) {
                $forms[(int) $formId]['name'] = (string) $name;
            }
        }

        return $forms;
    }

    /**
     * The id of the form's top-level Email field with that index; 0 when the form has none.
     * The index, not the id, is stored, so the setting survives a duplicated or imported form.
     */
    private function findEmailFieldId(int $formId, int $fieldIndex): int
    {
        if ($fieldIndex <= 0) {
            return 0;
        }

        foreach ($this->fieldService->getAllFields($formId) ?? [] as $field) {
            if (
                $field->getIndex() === $fieldIndex
                && strtolower($field->getType()) === 'email'
                && $field->getParentId() === null
            ) {
                return $field->getId();
            }
        }

        return 0;
    }

    /**
     * @param array<int, array{name: string, emailFieldId: int, settings: PrivacySettings}> $forms
     * @param int $offset Matching entries skipped, oldest first
     * @return list<int>
     * @throws QueryExecutionException
     */
    private function findEntryIds(array $forms, string $email, int $offset): array
    {
        $email = sanitize_email($email);
        if ($forms === [] || $email === '') {
            return [];
        }

        return $this->entryRepository->getSubmittedIdsByFieldValue(
            array_values(array_column($forms, 'emailFieldId')),
            $email,
            self::PAGE_SIZE,
            $offset
        );
    }

    /**
     * @param list<int> $entryIds
     * @return int Entries deleted
     */
    private function deleteEntries(array $entryIds): int
    {
        try {
            return $this->entryService->getTrashManager()->permanentlyDeleteEntries($entryIds);
        } catch (\Throwable $exception) {
            // Also what a listener of `ivyforms/entry/before_delete` throws.
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms: erasing personal data failed: ' . $exception->getMessage());
            }

            return 0;
        }
    }

    /**
     * @param array{name: string, emailFieldId: int, settings: PrivacySettings} $form
     * @return array<string, mixed>
     */
    private function exportItem(Entry $entry, array $form): array
    {
        $strings = BackendStrings::getEntriesStrings();
        $settings = $form['settings'];

        $data = [
            ['name' => $strings['form_name'], 'value' => $form['name']],
            ['name' => $strings['entry_id'], 'value' => (string) $entry->getId()],
        ];

        $dateCreated = EntryPersonalDataText::date($entry->getDateCreated());
        $details = [
            PrivacySettings::EXPORT_DATE_CREATED => [$strings['date_submitted'], $dateCreated],
            PrivacySettings::EXPORT_IP_ADDRESS   => [$strings['ip_address'], (string) $entry->getIpAddress()],
            PrivacySettings::EXPORT_SOURCE_URL   => [$strings['source_url'], (string) $entry->getSourceURL()],
            PrivacySettings::EXPORT_USER_AGENT   => [$strings['user_agent'], (string) $entry->getUserAgent()],
        ];
        foreach ($details as $exportData => [$name, $value]) {
            if ($settings->exports($exportData) && $value !== '') {
                $data[] = ['name' => $name, 'value' => $value];
            }
        }

        if ($settings->exports(PrivacySettings::EXPORT_FIELD_VALUES)) {
            $data = array_merge($data, $this->exportFieldValues($entry));
        }

        return [
            'group_id'          => self::TOOL_ID,
            'group_label'       => $strings['personal_data_tool_name'],
            'group_description' => $strings['personal_data_group_description'],
            'item_id'           => self::TOOL_ID . '-' . $entry->getId(),
            'data'              => $data,
        ];
    }

    /**
     * The entry's answers as label and text, in the order they are stored.
     *
     * @return list<array{name: string, value: string}>
     */
    private function exportFieldValues(Entry $entry): array
    {
        $entryFields = $this->entryService->getEntryFieldManager()->getEntryFields([['id' => $entry->getId()]]);
        $fieldIds = array_values(array_unique(array_map(
            static fn($entryField): int => (int) $entryField['fieldId'],
            $entryFields
        )));
        $fieldsById = $fieldIds !== [] ? $this->fieldService->getFieldsByIds($fieldIds) : [];

        $answers = [];
        foreach ($entryFields as $entryField) {
            $field = $fieldsById[(int) $entryField['fieldId']] ?? null;
            if ($field === null || in_array(strtolower($field->getType()), self::SKIPPED_FIELD_TYPES, true)) {
                continue;
            }

            $value = EntryPersonalDataText::fieldValue(
                strtolower($field->getType()),
                $entryField['fieldValue'] ?? ''
            );
            if ($value === '') {
                continue;
            }

            $label = $field->getFieldGeneralSettings()->getLabel();
            $answers[] = ['name' => $label !== '' ? $label : $field->getType(), 'value' => $value];
        }

        return $answers;
    }

    /**
     * @param list<string> $messages
     * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
     */
    private static function eraseResult(int $removed, bool $retained, array $messages, bool $done): array
    {
        return [
            'items_removed'  => $removed > 0,
            'items_retained' => $retained,
            'messages'       => $messages,
            'done'           => $done,
        ];
    }
}
