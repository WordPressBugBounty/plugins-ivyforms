<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Repository\Entry;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\EntryQueryHelper;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Factory\Entry\EntryFactory;
use IvyForms\Repository\AbstractRepository;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Form\FormsTable;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Constrained reads and writes for Save & Continue draft rows of the entries table. Whether a
 * draft may be resumed is decided by {@see \IvyForms\Services\Entry\DraftEntryService}.
 */
class DraftEntryRepository extends AbstractRepository implements DraftEntryRepositoryInterface
{
    /**
     * The draft behind a resume token hash, only while it is a draft of this form and has not
     * expired.
     *
     * @throws QueryExecutionException
     */
    public function findResumableDraft(int $formId, string $resumeTokenHash, string $now): ?Entry
    {
        return $this->selectResumableDraft($formId, $resumeTokenHash, $now, '');
    }

    /**
     * Like {@see self::findResumableDraft()}, and the row stays locked until the caller's
     * transaction ends, so a concurrent save or submit waits for it.
     *
     * @throws QueryExecutionException
     */
    public function lockResumableDraft(int $formId, string $resumeTokenHash, string $now): ?Entry
    {
        return $this->selectResumableDraft($formId, $resumeTokenHash, $now, ' FOR UPDATE');
    }

    /**
     * @throws QueryExecutionException
     */
    private function selectResumableDraft(int $formId, string $resumeTokenHash, string $now, string $lockClause): ?Entry
    {
        // A draft in Trash was deleted by an admin, so its resume link no longer works.
        $sql = "SELECT * FROM {$this->table}
            WHERE formId = %d AND lifecycleStatus = %s AND resumeTokenHash = %s AND expiresAt > %s
            AND " . TrashQueryHelper::activeClause(TrashQueryHelper::COLUMN) . "
            LIMIT 1{$lockClause}";

        $row = $this->wpdb->get_row(
            $this->wpdb->prepare($sql, $formId, Entry::LIFECYCLE_DRAFT, $resumeTokenHash, $now),
            ARRAY_A
        );
        if ($this->wpdb->last_error !== '') {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        return is_array($row) ? EntryFactory::create($row) : null;
    }

    /**
     * Write an entry's draft lifecycle columns (and its dates) after a draft lifecycle change.
     *
     * @throws QueryExecutionException
     */
    public function saveLifecycle(Entry $entry): void
    {
        $data = $entry->toArray(true);
        $row = self::lifecycleColumns($data) + [
            'dateCreated' => $data['dateCreated'],
            'dateEdited'  => current_time('mysql'),
        ];

        $result = $this->wpdb->update(
            $this->table,
            $row,
            ['id' => $entry->getId()],
            ['%s', '%s', '%s', '%s', '%s', '%s', '%s'],
            ['%d']
        );

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_update_data'] . __CLASS__
            );
        }
    }

    /**
     * Delete a draft row and its field values. Never touches a submitted entry.
     *
     * @throws QueryExecutionException|InvalidArgumentException
     */
    public function deleteDraft(int $entryId): void
    {
        $this->deleteDraftsByIds([$entryId]);
    }

    /**
     * Delete up to `$limit` drafts that expired before `$now`, with their field values. A draft in
     * Trash, on its own or with its form, is skipped: Trash keeps it until an admin restores it or
     * deletes it permanently.
     *
     * @return int Number of deleted drafts.
     *
     * @throws QueryExecutionException|InvalidArgumentException
     */
    public function deleteExpiredDrafts(string $now, int $limit): int
    {
        $formsTable = FormsTable::getTableName();
        $ids = $this->wpdb->get_col($this->wpdb->prepare(
            "SELECT e.id FROM {$this->table} e LEFT JOIN {$formsTable} f ON f.id = e.formId
                WHERE e.lifecycleStatus = %s AND e.expiresAt <= %s
                AND " . TrashQueryHelper::activeClause('e.' . TrashQueryHelper::COLUMN) . "
                AND " . TrashQueryHelper::activeClause('f.' . TrashQueryHelper::COLUMN) . " LIMIT %d",
            Entry::LIFECYCLE_DRAFT,
            $now,
            $limit
        ));

        return $this->deleteDraftsByIds(array_map('intval', $ids));
    }

    /**
     * Drafts owned by a WordPress user or holding the email address in one of their answers
     * (privacy export and erasure).
     *
     * @return Entry[]
     *
     * @throws QueryExecutionException|InvalidArgumentException
     */
    public function findDraftsByUserOrEmail(int $userId, string $email, int $limit, int $offset): array
    {
        $entryFieldsTable = EntryFieldsTable::getTableName();
        $rows = $this->wpdb->get_results($this->wpdb->prepare(
            "SELECT DISTINCT e.* FROM {$this->table} e
                LEFT JOIN {$entryFieldsTable} ef ON ef.entryId = e.id
                WHERE e.lifecycleStatus = %s AND ((%d > 0 AND e.userId = %d) OR ef.fieldValue = %s)
                ORDER BY e.id ASC LIMIT %d OFFSET %d",
            Entry::LIFECYCLE_DRAFT,
            $userId,
            $userId,
            $email,
            $limit,
            $offset
        ), ARRAY_A);

        if (!is_array($rows)) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_search_entries'] . __CLASS__
            );
        }

        return array_map([EntryFactory::class, 'create'], $rows);
    }

    /**
     * @param int[] $entryIds
     *
     * @throws QueryExecutionException|InvalidArgumentException
     */
    private function deleteDraftsByIds(array $entryIds): int
    {
        $entryIds = EntryQueryHelper::normalizePositiveIds($entryIds);
        if ($entryIds === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($entryIds), '%d'));
        $draftIds = array_map('intval', $this->wpdb->get_col($this->wpdb->prepare(
            "SELECT id FROM {$this->table} WHERE id IN ({$placeholders}) AND lifecycleStatus = %s",
            ...array_merge($entryIds, [Entry::LIFECYCLE_DRAFT])
        )));
        if ($draftIds === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($draftIds), '%d'));
        $entryFieldsTable = EntryFieldsTable::getTableName();
        $fieldsDeleted = $this->wpdb->query($this->wpdb->prepare(
            "DELETE FROM {$entryFieldsTable} WHERE entryId IN ({$placeholders})",
            ...$draftIds
        ));
        $entriesDeleted = $this->wpdb->query($this->wpdb->prepare(
            "DELETE FROM {$this->table} WHERE id IN ({$placeholders}) AND lifecycleStatus = %s",
            ...array_merge($draftIds, [Entry::LIFECYCLE_DRAFT])
        ));

        if ($fieldsDeleted === false || $entriesDeleted === false) {
            throw new QueryExecutionException(
                sprintf(
                    BackendStrings::getExceptionStrings()['failed_delete_by_ids'],
                    implode(', ', $draftIds),
                    $this->table
                )
            );
        }

        return (int) $entriesDeleted;
    }

    /**
     * Draft lifecycle columns of an entry, as stored.
     *
     * @param array<string, mixed> $data Entry array from {@see Entry::toArray()} with `$raw` true.
     * @return array<string, string|null>
     */
    public static function lifecycleColumns(array $data): array
    {
        return [
            'lifecycleStatus' => $data['lifecycleStatus'],
            'expiresAt'       => $data['expiresAt'],
            'expiryWarningAt' => $data['expiryWarningAt'],
            'resumeTokenHash' => $data['resumeTokenHash'],
            'draftMeta'       => $data['draftMeta'] === [] ? null : (string) wp_json_encode($data['draftMeta']),
        ];
    }
}
