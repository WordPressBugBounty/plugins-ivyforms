<?php

namespace IvyForms\Services\Entry\Managers;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Features\Features;
use IvyForms\Common\Helpers\PartialLifecycleHelper;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Entity\Form\Form;
use IvyForms\Repository\Entry\EntryRepositoryInterface;
use IvyForms\Repository\Form\FormRepositoryInterface;
use IvyForms\Services\Entry\DraftEntryService;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Form\PrivacySettings;

/**
 * Manages Entry repository operations.
 */
class EntryManager
{
    private EntryRepositoryInterface $entryRepository;

    private FormRepositoryInterface $formRepository;

    public function __construct(EntryRepositoryInterface $entryRepository, FormRepositoryInterface $formRepository)
    {
        $this->entryRepository = $entryRepository;
        $this->formRepository = $formRepository;
    }

    /**
     * Create a new entry. Every new entry, draft or submitted, is stored here, so a form that
     * does not store the visitor's IP address gets none on any of them.
     *
     * @param Entry $entryData
     * @return int Entry ID
     */
    public function createEntry(Entry $entryData): int
    {
        if ($entryData->getIpAddress() !== null && $this->formDoesNotStoreIp($entryData->getFormId())) {
            $entryData->setIpAddress(null);
        }

        return $this->entryRepository->add($entryData);
    }

    /**
     * Whether the form's Privacy settings ask not to store the visitor's IP address (IVY-1777).
     */
    public function formDoesNotStoreIp(int $formId): bool
    {
        if (!Features::enabled(PrivacySettings::PERSONAL_DATA_FEATURE_FLAG)) {
            return false;
        }

        $form = $this->formRepository->getById($formId);

        return $form instanceof Form && $form->getPrivacySettings()->isDoNotStoreIp();
    }

    /**
     * Get a specific entry by its ID.
     *
     * @param int $entryId
     * @return object
     * @throws NotFoundException If the entry is not found
     */
    public function getEntry(int $entryId): object
    {
        $entry = $this->entryRepository->getById($entryId);

        if (!$entry) {
            throw new NotFoundException(
                BackendStrings::getExceptionStrings()['entry_not_found']
            );
        }

        return $entry;
    }

    /**
     * Search for entries based on parameters.
     *
     * @param array<string, mixed> $params
     * @return array<mixed>
     */
    public function searchEntries(array $params): array
    {
        return $this->entryRepository->search($params);
    }

    /**
     * Get the count of entry filters.
     *
     * @param array<string, mixed>|null $params
     * @return array<mixed>
     */
    public function getFilterCount(?array $params = null): array
    {
        $counts = $this->entryRepository->getFilterCount($params);
        $hasPartialEntries = Features::enabled(DraftEntryService::FEATURE_FLAG)
            || PartialLifecycleHelper::knownStatuses() !== [];
        if (!$hasPartialEntries) {
            return $counts;
        }

        return $counts + $this->entryRepository->getLifecycleCounts($params);
    }

    /**
     * Get the count of entries for multiple form IDs.
     *
     * @param int[] $formIds
     * @return array<int, int> formId => count
     */
    public function getEntryCountByFormIds(array $formIds): array
    {
        return $this->entryRepository->getEntryCountByFormIds($formIds);
    }

    /**
     * Update the starred status of an entry.
     *
     * @param int $entryId
     * @param bool $value
     * @return void
     * @throws NotFoundException If the entry is in Trash
     */
    public function updateEntryStarred(int $entryId, bool $value): void
    {
        $this->assertNotInTrash($entryId);
        $this->entryRepository->updateEntryStarred($entryId, $value);
    }

    /**
     * Update the status of an entry.
     *
     * @param int $entryId
     * @param string $status
     * @return void
     * @throws NotFoundException If the entry is in Trash
     */
    public function updateEntryStatus(int $entryId, string $status): void
    {
        $this->assertNotInTrash($entryId);
        $this->entryRepository->updateEntryStatus($entryId, $status);
    }

    /**
     * An entry in Trash keeps the read/starred state it gets back on Restore.
     *
     * @throws NotFoundException
     */
    private function assertNotInTrash(int $entryId): void
    {
        if (!TrashQueryHelper::isTrashEnabled()) {
            return;
        }

        $entry = $this->entryRepository->getById($entryId);
        if ($entry instanceof Entry && $entry->isTrashed()) {
            throw new NotFoundException(
                BackendStrings::getExceptionStrings()['entry_not_found']
            );
        }
    }

    /**
     * Bulk update a column for multiple entries.
     *
     * @param string $column Column name to update
     * @param mixed $value Value to set
     * @param array<int> $ids Array of entry IDs
     * @return int Number of updated entries
     */
    public function bulkUpdateColumn(string $column, $value, array $ids): int
    {
        return $this->entryRepository->bulkUpdateColumn($column, $value, $ids);
    }

    /**
     * Get all possible entry columns
     *
     * @return array<string, string>
     */
    public static function getAllEntryColumns(): array
    {
        return [
            'id'            => BackendStrings::getEntriesStrings()['id'],
            'formId'        => BackendStrings::getEntriesStrings()['form_id'],
            'userId'        => BackendStrings::getEntriesStrings()['user_id'],
            'dateCreated'   => BackendStrings::getEntriesStrings()['date_created'],
            'status'        => BackendStrings::getEntriesStrings()['status'],
            'ipAddress'     => BackendStrings::getEntriesStrings()['ip_address'],
            'userAgent'     => BackendStrings::getEntriesStrings()['user_agent'],
            'sourceURL'     => BackendStrings::getEntriesStrings()['source_url'],
            'starred'       => BackendStrings::getEntriesStrings()['starred'],
        ];
    }
}
