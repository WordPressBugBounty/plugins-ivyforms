<?php

namespace IvyForms\Services\Entry\Managers;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Repository\Entry\EntryRepositoryInterface;
use IvyForms\Repository\EntryField\EntryFieldRepositoryInterface;
use IvyForms\Services\Entry\EntryNoteService;

/**
 * Handles bulk entry deletion operations across forms.
 */
class EntryDeletionManager
{
    private EntryRepositoryInterface $entryRepository;
    private EntryFieldRepositoryInterface $entryFieldRepository;
    private EntryNoteService $entryNoteService;

    public function __construct(
        EntryRepositoryInterface $entryRepository,
        EntryFieldRepositoryInterface $entryFieldRepository,
        EntryNoteService $entryNoteService
    ) {
        $this->entryRepository = $entryRepository;
        $this->entryFieldRepository = $entryFieldRepository;
        $this->entryNoteService = $entryNoteService;
    }

    /**
     * Delete an entry by its ID.
     *
     * @param int $id
     * @return int
     * @throws QueryExecutionException
     */
    public function deleteEntry(int $id): int
    {
        // Notes first, as with the field values: a failed delete stops here and a retry finds both.
        $this->entryNoteService->deleteNotesForEntries([$id]);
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
     * @throws QueryExecutionException
     */
    public function deleteEntriesByIds(array $ids): int
    {
        if (empty($ids)) {
            return 0;
        }
        $this->entryNoteService->deleteNotesForEntries($ids);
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
