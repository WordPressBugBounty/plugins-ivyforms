<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry\Managers;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Repository\Entry\EntryRepositoryInterface;
use IvyForms\Services\Submission\SubmissionUploadCleaner;
use IvyForms\Services\Submission\SubmissionUploadPostAttachments;

/**
 * Moves entries in and out of Trash and owns the permanent-delete path for entries.
 *
 * Entries only: trashing a form never touches its entry rows (they are hidden through the
 * forms join), and nothing here looks at the owning form.
 */
class EntryTrashManager
{
    private EntryRepositoryInterface $entryRepository;
    private EntryDeletionManager $deletionManager;
    private SubmissionUploadPostAttachments $postAttachments;

    public function __construct(
        EntryRepositoryInterface $entryRepository,
        EntryDeletionManager $deletionManager,
        SubmissionUploadPostAttachments $postAttachments
    ) {
        $this->entryRepository = $entryRepository;
        $this->deletionManager = $deletionManager;
        $this->postAttachments = $postAttachments;
    }

    /**
     * @param list<int> $entryIds
     * @return int Number of entries moved to Trash
     * @throws QueryExecutionException
     */
    public function trashEntries(array $entryIds): int
    {
        $entryIds = TrashQueryHelper::normalizeIds($entryIds);
        if ($entryIds === []) {
            return 0;
        }

        // Entries already in Trash keep their date and do not fire the hook again.
        $trashedIds = $this->entryRepository->setDateTrashed($entryIds, current_time('mysql'));

        foreach ($trashedIds as $entryId) {
            /**
             * Fires after an entry is moved to Trash.
             *
             * @since 1.6.0
             *
             * Arguments:
             * - int $entryId The ID of the trashed entry.
             */
            do_action('ivyforms/entry/after_trash', $entryId);
        }

        return count($trashedIds);
    }

    /**
     * Trash All on the entries list of one form: the submitted entries the list shows, on the same
     * path (and hook) as moving them one by one. Drafts stay, so their resume links keep working.
     *
     * Starts no new chunk once $deadline has passed, so one request on a large form stays short;
     * the caller repeats it until `done`. The first chunk always runs, so every call makes progress.
     *
     * @param int $formId
     * @param float|null $deadline {@see TrashQueryHelper::deleteDeadline()}; null moves every entry
     * @return array{trashed: int, done: bool} Entries moved to Trash; done is false while some are left
     * @throws QueryExecutionException
     */
    public function trashEntriesByFormId(int $formId, ?float $deadline = null): array
    {
        if ($formId <= 0) {
            return ['trashed' => 0, 'done' => true];
        }

        $chunks  = array_chunk(
            $this->entryRepository->getActiveSubmittedIdsByFormId($formId),
            TrashQueryHelper::ID_CHUNK_SIZE
        );
        $trashed = 0;
        foreach ($chunks as $index => $chunk) {
            if ($index > 0 && $deadline !== null && microtime(true) >= $deadline) {
                return ['trashed' => $trashed, 'done' => false];
            }

            $trashed += $this->trashEntries($chunk);
        }

        return ['trashed' => $trashed, 'done' => true];
    }

    /**
     * @param list<int> $entryIds
     * @return int Number of entries restored
     * @throws QueryExecutionException
     */
    public function restoreEntries(array $entryIds): int
    {
        $entryIds = TrashQueryHelper::normalizeIds($entryIds);
        if ($entryIds === []) {
            return 0;
        }

        // Only entries that were in Trash come back and fire the hook.
        $restoredIds = $this->entryRepository->setDateTrashed($entryIds, null);

        foreach ($restoredIds as $entryId) {
            /**
             * Fires after an entry is restored from Trash.
             *
             * @since 1.6.0
             *
             * Arguments:
             * - int $entryId The ID of the restored entry.
             */
            do_action('ivyforms/entry/after_restore', $entryId);
        }

        return count($restoredIds);
    }

    /**
     * Remove the entry rows and their field values. Works for trashed and active ids alike.
     *
     * @param list<int> $entryIds
     * @return int Number of entry rows deleted
     * @throws QueryExecutionException
     */
    public function permanentlyDeleteEntries(array $entryIds): int
    {
        return $this->permanentlyDeleteEntriesUntil($entryIds, null)['deleted'];
    }

    /**
     * Same as permanentlyDeleteEntries(), but starts no new chunk once $deadline has passed, so one
     * request on a large Trash stays short. The first chunk always runs, so every call makes progress.
     *
     * @param list<int> $entryIds
     * @param float|null $deadline {@see TrashQueryHelper::deleteDeadline()}; null deletes every chunk
     * @return array{deleted: int, remainingIds: list<int>} Rows deleted, and the ids not reached yet
     * @throws QueryExecutionException
     */
    public function permanentlyDeleteEntriesUntil(array $entryIds, ?float $deadline): array
    {
        $chunks  = array_chunk(TrashQueryHelper::normalizeIds($entryIds), TrashQueryHelper::ID_CHUNK_SIZE);
        $deleted = 0;
        foreach ($chunks as $index => $chunk) {
            if ($index > 0 && $deadline !== null && microtime(true) >= $deadline) {
                return ['deleted' => $deleted, 'remainingIds' => array_merge(...array_slice($chunks, $index))];
            }

            $deleted += $this->deleteChunk($chunk);
        }

        return ['deleted' => $deleted, 'remainingIds' => []];
    }

    /**
     * @param list<int> $entryIds
     * @return list<int> The given entries that are in Trash
     * @throws QueryExecutionException
     */
    public function filterTrashedIds(array $entryIds): array
    {
        return $this->entryRepository->filterTrashedIds($entryIds);
    }

    /**
     * @param int $formId Limit to one form; 0 for every form
     * @return list<int> IDs of every individually trashed entry whose form is active
     * @throws QueryExecutionException
     */
    public function getTrashedEntryIds(int $formId = 0): array
    {
        return $this->entryRepository->getTrashedIds($formId);
    }

    /**
     * Permanently delete every trashed entry, optionally of one form (the entries list filtered by
     * form empties only that form's Trash) and limited to the ids the caller may delete.
     *
     * @param callable(list<int>): list<int>|null $filterAllowedIds Keeps the ids the caller may
     *        delete; null means no restriction (implicitly elevated roles).
     * @param int $formId 0 empties the Trash of every form
     * @param float|null $deadline Stop between chunks after it ({@see self::permanentlyDeleteEntriesUntil()})
     * @return array{deleted: int, done: bool} Rows deleted; done is false while trashed entries are left
     * @throws QueryExecutionException
     */
    public function emptyTrash(?callable $filterAllowedIds = null, int $formId = 0, ?float $deadline = null): array
    {
        $trashedIds = $this->getTrashedEntryIds($formId);

        if ($filterAllowedIds !== null) {
            $trashedIds = $filterAllowedIds($trashedIds);
        }

        $result = $this->permanentlyDeleteEntriesUntil($trashedIds, $deadline);

        return ['deleted' => $result['deleted'], 'done' => $result['remainingIds'] === []];
    }

    /**
     * Remove every entry of the given forms, trashed or active, on the same path that
     * fires `ivyforms/entry/before_delete` before the rows go away.
     *
     * @param list<int> $formIds
     * @param float|null $deadline Stop between chunks after it ({@see self::permanentlyDeleteEntriesUntil()})
     * @return bool True once the forms have no entries left
     * @throws QueryExecutionException
     */
    public function permanentlyDeleteEntriesByFormIds(array $formIds, ?float $deadline = null): bool
    {
        $formIds = TrashQueryHelper::normalizeIds($formIds);
        if ($formIds === []) {
            return true;
        }

        $entryIds = $this->entryRepository->getIdsByFormIds($formIds);

        return $this->permanentlyDeleteEntriesUntil($entryIds, $deadline)['remainingIds'] === [];
    }

    /**
     * One bounded `IN (...)` list: the hook, the uploaded files, then the field values and rows.
     *
     * @param list<int> $chunk
     * @return int Number of entry rows deleted
     * @throws QueryExecutionException
     */
    private function deleteChunk(array $chunk): int
    {
        /**
         * Fires right before entries are removed for good. This is the seam for
         * cleaning up linked resources (payments); lite removes uploaded files right after.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - int[] $chunk IDs of the entries about to be deleted.
         */
        do_action('ivyforms/entry/before_delete', $chunk);

        // Before the rows go: the file URLs are read from their field values.
        SubmissionUploadCleaner::deleteEntryUploads($chunk, $this->postAttachments);

        $this->deletionManager->deleteEntryFieldsByEntryIds($chunk);

        return $this->deletionManager->deleteEntriesByIds($chunk);
    }
}
