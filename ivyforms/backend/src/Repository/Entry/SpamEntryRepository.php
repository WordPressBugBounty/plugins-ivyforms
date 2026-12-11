<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Repository\Entry;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\EntryQueryHelper;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Repository\VisibleFormIdsQueryFilter;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Form\FormsTable;
use IvyForms\Services\InstallActions\Migrations\AddAkismetRequestToEntries;
use IvyForms\Services\InstallActions\Migrations\AddPartialEntryColumnsToEntries;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Entry data behind the spam status: the stored Akismet check body and the spam rows themselves.
 *
 * It reads and writes the entries table directly, without AbstractRepository's entity helpers.
 */
class SpamEntryRepository implements SpamEntryRepositoryInterface
{
    /** `akismetRequest` is a TEXT column; a longer body is not kept and gets rebuilt for a report. */
    private const AKISMET_REQUEST_MAX_BYTES = 65535;

    private string $table;

    /** @var mixed */
    private $wpdb;

    public function __construct(string $table)
    {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table = $table;
    }

    /**
     * @param array<string, string> $commentFields
     *
     * @throws QueryExecutionException
     */
    public function saveAkismetRequest(int $entryId, array $commentFields): void
    {
        if (!AddAkismetRequestToEntries::isCurrent()) {
            return;
        }

        $encodedRequest = wp_json_encode($commentFields);
        if (!is_string($encodedRequest) || strlen($encodedRequest) > self::AKISMET_REQUEST_MAX_BYTES) {
            return;
        }

        $result = $this->wpdb->update(
            $this->table,
            [AddAkismetRequestToEntries::COLUMN => $encodedRequest],
            ['id' => $entryId],
            ['%s'],
            ['%d']
        );

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_update_data'] . __CLASS__
            );
        }
    }

    /**
     * @param int[] $entryIds
     * @return array<int, array{
     *     id: int,
     *     formId: int,
     *     status: string,
     *     ipAddress: string,
     *     userAgent: string,
     *     sourceURL: string,
     *     lifecycleStatus: string,
     *     akismetRequest: array<string, string>|null
     * }>
     *
     * @throws QueryExecutionException
     */
    public function findReportRows(array $entryIds): array
    {
        $entryIds = EntryQueryHelper::normalizePositiveIds($entryIds);
        if ($entryIds === []) {
            return [];
        }

        $columns = 'id, formId, status, ipAddress, userAgent, sourceURL';
        if (AddAkismetRequestToEntries::isCurrent()) {
            $columns .= ', ' . AddAkismetRequestToEntries::COLUMN;
        }
        if (AddPartialEntryColumnsToEntries::isCurrent()) {
            $columns .= ', lifecycleStatus';
        }

        $placeholders = implode(',', array_fill(0, count($entryIds), '%d'));
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT {$columns} FROM {$this->table} WHERE id IN ({$placeholders})",
                ...$entryIds
            ),
            ARRAY_A
        );

        if (!is_array($rows)) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        $reportRows = [];
        foreach ($rows as $row) {
            $akismetRequest = json_decode((string) ($row[AddAkismetRequestToEntries::COLUMN] ?? ''), true);
            $reportRows[(int) $row['id']] = [
                'id'              => (int) $row['id'],
                'formId'          => (int) $row['formId'],
                'status'          => (string) $row['status'],
                'ipAddress'       => (string) $row['ipAddress'],
                'userAgent'       => (string) $row['userAgent'],
                'sourceURL'       => (string) $row['sourceURL'],
                'lifecycleStatus' => (string) ($row['lifecycleStatus'] ?? Entry::LIFECYCLE_SUBMITTED),
                'akismetRequest'  => is_array($akismetRequest) && $akismetRequest !== [] ? $akismetRequest : null,
            ];
        }

        return $reportRows;
    }

    /**
     * @return array<int, string>
     *
     * @throws QueryExecutionException
     */
    public function findFieldValues(int $entryId): array
    {
        $entryFieldsTable = EntryFieldsTable::getTableName();
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT fieldId, fieldValue FROM {$entryFieldsTable} WHERE entryId = %d",
                $entryId
            ),
            ARRAY_A
        );

        if (!is_array($rows)) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_get_entry_fields'] . __CLASS__
            );
        }

        $valuesByFieldId = [];
        foreach ($rows as $row) {
            $valuesByFieldId[(int) $row['fieldId']] = (string) $row['fieldValue'];
        }

        return $valuesByFieldId;
    }

    /**
     * @param int[]|null $visibleFormIds
     * @return int[]
     *
     * @throws QueryExecutionException
     */
    public function findSpamEntryIds(?int $formId, ?array $visibleFormIds, int $limit): array
    {
        // Spam in Trash, or of a form in Trash, belongs to Trash and is not listed in the spam view.
        $whereClauses = [
            'e.status = %s',
            EntryQueryHelper::getActiveEntryClause('e'),
            EntryQueryHelper::getActiveFormClause(),
        ];
        $queryParams = [Entry::STATUS_SPAM];

        if ($formId !== null) {
            $whereClauses[] = 'e.formId = %d';
            $queryParams[] = $formId;
        }

        if ($visibleFormIds !== null) {
            VisibleFormIdsQueryFilter::apply(
                ['visibleFormIds' => $visibleFormIds],
                $whereClauses,
                $queryParams,
                'e.formId'
            );
        }

        $queryParams[] = max(1, $limit);
        $ids = $this->wpdb->get_col(
            $this->wpdb->prepare(
                "SELECT e.id FROM {$this->table} e LEFT JOIN " . FormsTable::getTableName() . ' f ON e.formId = f.id'
                . ' WHERE ' . implode(' AND ', $whereClauses) . ' ORDER BY e.id ASC LIMIT %d',
                ...$queryParams
            )
        );

        if (!is_array($ids)) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_search_entries'] . __CLASS__
            );
        }

        return array_map('intval', $ids);
    }
}
