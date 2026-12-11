<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Factory\EntryNote\EntryNoteFactory;
use IvyForms\Repository\EntryNote\EntryNoteRepositoryInterface;
use IvyForms\Services\InstallActions\Migrations\EnsureEntryNotesTable;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Notes kept on an entry. For now only system notes, written when something happens to the
 * entry (e.g. its notifications are resent); the Entry Details page lists them.
 */
class EntryNoteService
{
    /** The entry's notifications were sent again. Content: `notifications` (names). */
    public const TYPE_NOTIFICATION_RESENT = 'notification_resent';

    private EntryNoteRepositoryInterface $entryNoteRepository;

    public function __construct(EntryNoteRepositoryInterface $entryNoteRepository)
    {
        $this->entryNoteRepository = $entryNoteRepository;
    }

    /**
     * Add a note by the current user, dated now.
     *
     * @param array<string, mixed> $content Details the note shows, stored as JSON.
     * @return int The note id.
     * @throws QueryExecutionException When the note is not saved, also while the notes table cannot
     *                                 be created yet (another request holds the lock, or a failed
     *                                 run waits for its retry).
     */
    public function addNote(int $entryId, string $type, array $content = []): int
    {
        if (!EnsureEntryNotesTable::ensureCurrent()) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_to_add_data'] . __CLASS__
            );
        }

        return $this->entryNoteRepository->add(EntryNoteFactory::create([
            'entryId'     => $entryId,
            'type'        => $type,
            'content'     => $content,
            'userId'      => get_current_user_id(),
            'dateCreated' => current_time('mysql'),
        ]));
    }

    /**
     * @return array<int, array<string, mixed>> Oldest first.
     * @throws QueryExecutionException Also while the notes table cannot be created yet, so the
     *                                 panel shows a failed load instead of "no notes".
     */
    public function getNotes(int $entryId): array
    {
        if (!EnsureEntryNotesTable::ensureCurrent()) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        $notes = [];
        foreach ($this->entryNoteRepository->getAllByEntryId($entryId) as $note) {
            $notes[] = $note->toArray();
        }

        return $notes;
    }

    /**
     * Callers delete the notes before the entries, so a failed delete leaves both in place to retry.
     *
     * @param int[] $entryIds
     * @throws QueryExecutionException
     */
    public function deleteNotesForEntries(array $entryIds): void
    {
        if ($entryIds === [] || !EnsureEntryNotesTable::isCurrent()) {
            return;
        }

        $this->entryNoteRepository->deleteByEntryIds($entryIds);
    }
}
