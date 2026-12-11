<?php

namespace IvyForms\Repository\EntryNote;

use IvyForms\Entity\EntryNote\EntryNote;

interface EntryNoteRepositoryInterface
{
    /**
     * @return array<EntryNote> Oldest first.
     */
    public function getAllByEntryId(int $entryId): array;

    public function add(EntryNote $entity): int;

    /**
     * @param int[] $entryIds
     * @return int Number of deleted notes.
     */
    public function deleteByEntryIds(array $entryIds): int;
}
