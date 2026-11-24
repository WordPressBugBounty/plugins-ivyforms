<?php

namespace IvyForms\Services\Entry\Managers;

use IvyForms\Repository\Entry\EntryRepositoryInterface;
use IvyForms\Repository\EntryField\EntryFieldRepositoryInterface;

/**
 * Handles bulk entry deletion operations across forms.
 */
class EntryDeletionManager
{
    private EntryRepositoryInterface $entryRepository;
    private EntryFieldRepositoryInterface $entryFieldRepository;

    public function __construct(
        EntryRepositoryInterface $entryRepository,
        EntryFieldRepositoryInterface $entryFieldRepository
    ) {
        $this->entryRepository = $entryRepository;
        $this->entryFieldRepository = $entryFieldRepository;
    }

    /**
     * Delete an entry by its ID.
     *
     * @param int $id
     * @return int
     */
    public function deleteEntry(int $id): int
    {
        $deleted = $this->entryRepository->delete($id);
        if ($deleted > 0) {
            do_action('ivyforms/entry/deleted', [$id]);
        }

        return $deleted;
    }

    /**
     * Delete multiple entries by their IDs in bulk.
     *
     * @param int[] $ids
     * @return int Number of deleted entries
     */
    public function deleteEntriesByIds(array $ids): int
    {
        if (empty($ids)) {
            return 0;
        }
        $deleted = $this->entryRepository->deleteMany($ids);
        if ($deleted > 0) {
            do_action('ivyforms/entry/deleted', array_values(array_map('intval', $ids)));
        }

        return $deleted;
    }

    /**
     * Delete all entry fields for multiple entry IDs in bulk.
     *
     * @param int[] $entryIds
     * @return int Number of deleted entry fields
     */
    public function deleteEntryFieldsByEntryIds(array $entryIds): int
    {
        if (empty($entryIds)) {
            return 0;
        }
        $allFields = $this->entryFieldRepository->findIdsByEntryIds($entryIds);
        if (empty($allFields)) {
            return 0;
        }
        return $this->entryFieldRepository->deleteMany($allFields);
    }
}
