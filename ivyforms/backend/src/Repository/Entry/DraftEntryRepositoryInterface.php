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
     * Delete up to `$limit` drafts that expired before `$now`, with their field values. Drafts in
     * Trash (on their own or with their form) are kept.
     *
     * @return int Number of deleted drafts.
     */
    public function deleteExpiredDrafts(string $now, int $limit): int;

    /**
     * Drafts owned by a WordPress user or holding the email address in one of their answers.
     *
     * @return Entry[]
     */
    public function findDraftsByUserOrEmail(int $userId, string $email, int $limit, int $offset): array;

    public function beginTransaction(): bool;

    public function commit(): bool;

    public function rollback(): bool;
}
