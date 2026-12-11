<?php

namespace IvyForms\Repository\Entry;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use IvyForms\Entity\Entry\Entry;

interface DraftEntryRepositoryInterface
{
    /**
     * The draft behind a resume token hash, only while it is a draft of this form and expires
     * after `$now`.
     */
    public function findResumableDraft(int $formId, string $resumeTokenHash, string $now): ?Entry;

    /**
     * Like {@see self::findResumableDraft()}, locking the row until the transaction ends.
     */
    public function lockResumableDraft(int $formId, string $resumeTokenHash, string $now): ?Entry;

    /**
     * Write an entry's draft lifecycle columns and its dates.
     */
    public function saveLifecycle(Entry $entry): void;

    /**
     * Delete a draft row and its field values. Never touches a submitted entry.
     */
    public function deleteDraft(int $entryId): void;

    /**
     * Delete up to `$limit` not-submitted entries (drafts and partial entries of add-ons) that
     * expired before `$now`, with their field values. Those in Trash (on their own or with their
     * form) are kept.
     *
     * @param callable(int[]): void|null $beforeDelete Called with the ids before the rows go.
     *
     * @return int Number of deleted entries.
     */
    public function deleteExpiredDrafts(string $now, int $limit, ?callable $beforeDelete = null): int;

    /**
     * Drafts owned by a WordPress user or holding the email address in one of their answers.
     *
     * @return Entry[]
     */
    public function findDraftsByUserOrEmail(int $userId, string $email, int $limit, int $offset): array;

    /**
     * The entry, whatever its lifecycle status, unless it is in Trash, locking the row until the
     * transaction ends.
     */
    public function lockActiveEntry(int $entryId): ?Entry;

    /**
     * Submit a not-submitted entry while its status is one of `$fromStatuses` and it is not in
     * Trash, in one UPDATE. Clears the partial columns and keeps `dateCreated`.
     *
     * @param string[] $fromStatuses
     *
     * @return bool True only when this call changed the row.
     */
    public function submitPartial(int $entryId, array $fromStatuses, string $now): bool;

    public function beginTransaction(): bool;

    public function commit(): bool;

    public function rollback(): bool;
}
