<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Repository\Entry\DraftEntryRepositoryInterface;
use IvyForms\Services\InstallActions\Migrations\AddPartialEntryColumnsToEntries;
use IvyForms\Services\Submission\SubmissionUploadCleaner;
use IvyForms\Services\Submission\SubmissionUploadPostAttachments;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Lifecycle changes of partial entries an add-on stores with its own registered status: move one
 * to another status or expiry, or submit it. Also deletes expired not-submitted entries (drafts
 * and partial entries of add-ons).
 */
final class PartialEntryService
{
    private const PURGE_BATCH = 500;
    private const PURGE_MAX_BATCHES = 20;

    private DraftEntryRepositoryInterface $draftEntryRepository;
    private SubmissionUploadPostAttachments $postAttachments;

    public function __construct(
        DraftEntryRepositoryInterface $draftEntryRepository,
        SubmissionUploadPostAttachments $postAttachments
    ) {
        $this->draftEntryRepository = $draftEntryRepository;
        $this->postAttachments      = $postAttachments;
    }

    /**
     * Move a not-submitted entry to a registered add-on status, or keep its status and change
     * only `expiresAt`. See {@see Entry::changePartialStatus()}.
     *
     * @param string|null $expiresAt Site time, `Y-m-d H:i:s`, or null for no expiry.
     *
     * @throws NotFoundException When the entry does not exist or is in Trash.
     * @throws InvalidArgumentException When the entry is submitted or the status is not registered.
     * @throws QueryExecutionException
     */
    public function changeStatus(int $entryId, string $lifecycleStatus, ?string $expiresAt): void
    {
        $this->inTransaction(function () use ($entryId, $lifecycleStatus, $expiresAt): void {
            $entry = $this->draftEntryRepository->lockActiveEntry($entryId);
            if ($entry === null) {
                throw new NotFoundException(BackendStrings::getExceptionStrings()['entry_not_found']);
            }

            $entry->changePartialStatus($lifecycleStatus, $expiresAt);
            $this->draftEntryRepository->saveLifecycle($entry);
        });
    }

    /**
     * Submit a partial entry while its status is one of `$fromStatuses` and it is not in Trash.
     * One UPDATE, so of concurrent callers only one gets true. The partial columns (expiry, token
     * hash, progress metadata) are cleared; `dateCreated` is kept.
     *
     * @param string[] $fromStatuses
     *
     * @return bool True only for the caller whose update changed the row.
     *
     * @throws QueryExecutionException
     */
    public function submitPartial(int $entryId, array $fromStatuses): bool
    {
        $fromStatuses = array_values(array_diff(
            array_filter(array_map('strval', $fromStatuses)),
            [Entry::LIFECYCLE_SUBMITTED]
        ));
        if ($entryId <= 0 || $fromStatuses === []) {
            return false;
        }

        return $this->draftEntryRepository->submitPartial($entryId, $fromStatuses, current_time('mysql'));
    }

    /**
     * Delete expired drafts and their answers, in batches. Runs whatever the add-on or license
     * state, so unfinished answers do not outlive their stated expiry.
     *
     * @return int Number of deleted drafts.
     *
     * @throws QueryExecutionException|InvalidArgumentException
     */
    public function purgeExpiredDrafts(): int
    {
        if (!AddPartialEntryColumnsToEntries::isCurrent()) {
            return 0;
        }

        $now = current_time('mysql');
        $total = 0;
        $batches = 0;
        do {
            $deleted = $this->inTransaction(
                fn(): int => $this->draftEntryRepository->deleteExpiredDrafts(
                    $now,
                    self::PURGE_BATCH,
                    function (array $entryIds): void {
                        $this->beforePermanentDelete($entryIds);
                    }
                )
            );
            $total += $deleted;
            $batches++;
        } while ($deleted === self::PURGE_BATCH && $batches < self::PURGE_MAX_BATCHES);

        return $total;
    }

    /**
     * What the Trash does before it removes entries for good: tell listeners, then delete the
     * uploaded files (their URLs are read from the field values, so the rows must still exist).
     *
     * @param int[] $entryIds
     */
    private function beforePermanentDelete(array $entryIds): void
    {
        /** This action is documented in Services/Entry/Managers/EntryTrashManager.php */
        do_action('ivyforms/entry/before_delete', $entryIds);

        SubmissionUploadCleaner::deleteEntryUploads($entryIds, $this->postAttachments);
    }

    /**
     * Run `$callback` in a database transaction: committed when it returns, rolled back when it
     * throws.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     *
     * @throws \Throwable
     */
    private function inTransaction(callable $callback)
    {
        if (!$this->draftEntryRepository->beginTransaction()) {
            throw new QueryExecutionException(BackendStrings::getAllFormsStrings()['unable_to_save_data'] . __CLASS__);
        }

        try {
            $result = $callback();
        } catch (\Throwable $exception) {
            $this->draftEntryRepository->rollback();

            throw $exception;
        }

        $this->draftEntryRepository->commit();

        return $result;
    }
}
