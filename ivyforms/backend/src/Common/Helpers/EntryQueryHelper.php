<?php

namespace IvyForms\Common\Helpers;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Repository\DateRangeQueryFilter;
use IvyForms\Repository\VisibleFormIdsQueryFilter;
use IvyForms\Services\InstallActions\DB\Entry\EntriesTable;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Form\FormsTable;
use IvyForms\Services\Translations\BackendStrings;

class EntryQueryHelper
{
    /**
     * Helper to return search conditions for entries (for complexity reduction)
     *
     * @param array<string, mixed>|null $params
     * @return array<string>
     */
    public static function getEntrySearchConditions(?array $params = null): array
    {
        $conditions = [
            'e.id LIKE %s',
            'e.formId LIKE %s',
            'f.name LIKE %s',
        ];
        // Only include fieldValue if searchFieldValue is true (default true for BC)
        if (!isset($params['searchFieldValue']) || $params['searchFieldValue']) {
            $conditions[] = 'eft.fieldValue LIKE %s';
        }
        return $conditions;
    }

    /**
     * Get entry fields SQL and params for the given entries.
     *
     * @param array<int, array<string, mixed>> $entries
     * @return array{sql: string, params: array<int, int>}
     * @throws InvalidArgumentException
     */
    public static function getEntryFieldsQuery(array $entries): array
    {
        if (empty($entries)) {
            return ['sql' => '', 'params' => []];
        }
        $entryIds = array_column($entries, 'id');
        $placeholders = implode(',', array_fill(0, count($entryIds), '%d'));
        $entryFieldsTable = EntryFieldsTable::getTableName();
        $sql = "SELECT * FROM {$entryFieldsTable} WHERE entryId IN ($placeholders)";
        return ['sql' => $sql, 'params' => $entryIds];
    }

    /**
     * Get the count of entries for a specific form (SQL and params).
     *
     * @param string $table
     * @param int $formId
     * @return array{sql: string, params: array<int, int|string>}
     */
    public static function getCountByFormIdQuery(string $table, int $formId): array
    {
        // Submitted, active entries only, so drafts and Trash do not inflate badges.
        $sql = "SELECT COUNT(*) FROM {$table} WHERE formId = %d AND " . self::getActiveEntryClause()
            . DraftEntryQueryHelper::submittedOnlyClause() . ' AND ' . SpamEntryQueryHelper::notSpamClause();
        return ['sql' => $sql, 'params' => [$formId]];
    }

    /**
     * Get the count of entries for the filter dropdown (SQL and params).
     *
     * @param string $table
     * @param array<string, mixed>|null $params
     * @return array{sql: string, params: array<int, int|string>}
     */
    public static function getFilterCountQuery(string $table, ?array $params = null): array
    {
        // The date range is bound per column below: created date for the badges, trash date for Trash.
        $scope = self::buildCountScope($table, array_diff_key($params ?? [], ['dateRange' => true]));

        // Read/starred badges count active entries of the lifecycle filter; the Trash badge counts
        // every trashed entry, drafts too, as the Trash view lists them all.
        $columns = TrashQueryHelper::filterCountColumns(
            [
                'readTrueCount'     => "e.status = 'read'",
                'readFalseCount'    => "e.status = 'unread'",
                // Spam is its own view, so it stays out of the starred totals.
                'starredTrueCount'  => 'e.starred = 1 AND ' . SpamEntryQueryHelper::notSpamClause('e.'),
                'starredFalseCount' => 'e.starred = 0 AND ' . SpamEntryQueryHelper::notSpamClause('e.'),
                'spamCount'         => "e.status = '" . Entry::STATUS_SPAM . "'",
            ],
            'e.' . TrashQueryHelper::COLUMN,
            'e.dateCreated',
            DateRangeQueryFilter::fromParams($params),
            DraftEntryQueryHelper::lifecycleCondition($params)
        );
        $sql = "SELECT
            {$columns['sql']}
        FROM {$scope['from']}
        {$scope['where']}";
        return ['sql' => $sql, 'params' => array_merge($columns['params'], $scope['params'])];
    }

    /**
     * Form, date range and visible-form filters shared by the filter counts. Entries are aliased
     * `e` and joined to their form as `f`, so entries of a form in Trash drop out.
     *
     * @param string $table Entries table
     * @param array<string, mixed>|null $params
     * @return array{clauses: array<int, string>, params: array<int, int|string>, from: string, where: string}
     */
    public static function buildCountScope(string $table, ?array $params): array
    {
        $whereClauses = [self::getActiveFormClause()];
        $queryParams = [];
        if (!empty($params['filters']['formId'])) {
            $whereClauses[] = 'e.formId = %d';
            $queryParams[] = (int)$params['filters']['formId'];
        }

        DateRangeQueryFilter::apply(
            DateRangeQueryFilter::fromParams($params),
            'e.dateCreated',
            $whereClauses,
            $queryParams
        );

        VisibleFormIdsQueryFilter::apply($params, $whereClauses, $queryParams, 'e.formId');

        return [
            'clauses' => $whereClauses,
            'params' => $queryParams,
            'from' => "{$table} e LEFT JOIN " . FormsTable::getTableName() . ' f ON e.formId = f.id',
            'where' => 'WHERE ' . implode(' AND ', $whereClauses),
        ];
    }

    /**
     * WHERE fragment that keeps only entries whose form is not in Trash.
     * Assumes the forms table is joined with alias `f`.
     *
     * @return string
     */
    public static function getActiveFormClause(): string
    {
        return TrashQueryHelper::activeClause('f.' . TrashQueryHelper::COLUMN);
    }

    /**
     * WHERE fragment that keeps only entries not individually moved to Trash.
     *
     * @param string $alias Entries table alias, empty when the query has none
     * @return string
     */
    public static function getActiveEntryClause(string $alias = ''): string
    {
        return TrashQueryHelper::activeClause(($alias !== '' ? $alias . '.' : '') . TrashQueryHelper::COLUMN);
    }

    /**
     * Get the count of entries for multiple form IDs (SQL and params).
     *
     * @param int[] $formIds
     * @return array{sql: string, params: array<int, int>, formIds: array<int, int>}
     * @throws InvalidArgumentException
     */
    public static function getEntryCountByFormIdsQuery(array $formIds): array
    {
        if (empty($formIds)) {
            return ['sql' => '', 'params' => [], 'formIds' => []];
        }
        $formIds = array_map('intval', $formIds);
        $placeholders = implode(',', array_fill(0, count($formIds), '%d'));
        $tableName = EntriesTable::getTableName();
        // Submitted, active entries; in the forms Trash view this is how many come back on Restore.
        $sql = "SELECT formId, COUNT(*) as count FROM {$tableName}"
            . " WHERE formId IN ($placeholders) AND " . self::getActiveEntryClause()
            . DraftEntryQueryHelper::submittedOnlyClause() . ' AND ' . SpamEntryQueryHelper::notSpamClause()
            . ' GROUP BY formId';
        return ['sql' => $sql, 'params' => $formIds, 'formIds' => $formIds];
    }

    /**
     * Build the SELECT query and parameters for entries, with or without pagination.
     * @param string $entriesTable
     * @param string $join
     * @param string $whereClauses
     * @param string $sortColumn
     * @param string $order
     * @param array<int|string, mixed> $queryParams
     * @param int|string $perPage
     * @param int $page
     * @return array{sql: string, params: array<int|string, mixed>}
     */
    public static function buildEntrySelectQuery(
        string $entriesTable,
        string $join,
        string $whereClauses,
        string $sortColumn,
        string $order,
        array $queryParams,
        $perPage,
        int $page
    ): array {
        $isAll = ($perPage === 'all' || $perPage === 0);
        if ($isAll) {
            $sql = "SELECT DISTINCT e.* FROM {$entriesTable} e $join
            WHERE {$whereClauses} ORDER BY {$sortColumn} {$order}";
            return ['sql' => $sql, 'params' => $queryParams];
        }
        $perPage = max((int)$perPage, 1);
        $offset = ($page - 1) * $perPage;
        $params = $queryParams;
        $params[] = $perPage;
        $params[] = $offset;
        $sql = "SELECT DISTINCT e.* FROM {$entriesTable} e $join
        WHERE {$whereClauses} ORDER BY {$sortColumn} {$order} LIMIT %d OFFSET %d";
        return ['sql' => $sql, 'params' => $params];
    }

    /**
     * Get the JOIN clause for entries, entry fields, and forms.
     *
     * @return string
     * @throws InvalidArgumentException
     */
    public static function getEntryJoinClause(): string
    {
        $entryFieldsTable = EntryFieldsTable::getTableName();
        $formsTable = FormsTable::getTableName();
        $join = " LEFT JOIN {$entryFieldsTable} eft ON e.id = eft.entryId ";
        $join .= " LEFT JOIN {$formsTable} f ON e.formId = f.id ";
        return $join;
    }

    /**
     * Build search WHERE clause and query parameters for entry search.
     * @param array<string, mixed>|null $params
     * @return array{where: string|null, params: array<int, string>}
     */
    public static function buildSearchWhereClause(?array $params): array
    {
        if (!empty($params['search'])) {
            global $wpdb;
            $searchEscaped = '%' . $wpdb->esc_like($params['search']) . '%';
            $searchConditions = self::getEntrySearchConditions($params);
            $where = '(' . implode(' OR ', $searchConditions) . ')';
            $queryParams = array_fill(0, count($searchConditions), $searchEscaped);
            return ['where' => $where, 'params' => $queryParams];
        }
        return ['where' => null, 'params' => []];
    }

    /**
     * Build filter WHERE clause and query parameters for entry filter.
     * @param array<string, mixed>|null $params
     * @param array<int, string> $filterableColumns
     * @return array{where: array<int, string>, params: array<int, string>}
     */
    public static function buildFilterWhereClause(?array $params, array $filterableColumns): array
    {
        $whereClauses = [];
        $queryParams = [];
        if (!empty($params['filters'])) {
            foreach ($params['filters'] as $key => $value) {
                if (!in_array($key, $filterableColumns, true) || $value === null || $value === '') {
                    continue;
                }
                $sanitized = sanitize_text_field((string) $value);
                if ($key === 'lifecycleStatus' && $sanitized === 'expiring_soon') {
                    $expiring = DraftEntryQueryHelper::buildExpiringSoonWhere('e.');
                    $whereClauses[] = '(' . $expiring['sql'] . ')';
                    $queryParams = array_merge($queryParams, $expiring['params']);
                    continue;
                }
                $whereClauses[] = "e.{$key} = %s";
                $queryParams[] = $sanitized;
            }
        }
        return ['where' => $whereClauses, 'params' => $queryParams];
    }

    /**
     * Build form name lookup SQL and params for the given entry rows.
     *
     * @param array<int, array<string, mixed>> $results
     * @return array{sql: string, params: array<int, int>}
     */
    public static function getFormNamesByIdsQuery(array $results, string $formsTable): array
    {
        if ($results === []) {
            return ['sql' => '', 'params' => []];
        }

        $formIds = array_values(array_unique(array_map('intval', array_column($results, 'formId'))));
        $formIds = array_values(array_filter($formIds));
        if ($formIds === []) {
            return ['sql' => '', 'params' => []];
        }

        $placeholders = implode(',', array_fill(0, count($formIds), '%d'));
        $sql = "SELECT id, name FROM {$formsTable} WHERE id IN ($placeholders)";

        return ['sql' => $sql, 'params' => $formIds];
    }

    /**
     * @param list<int|string> $ids
     * @return list<int>
     */
    public static function normalizePositiveIds(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static function (int $id): bool {
                return $id > 0;
            }
        )));
    }

    /**
     * @param int[] $entryIds
     * @return array{sql: string, params: list<int>}
     */
    public static function getFormIdsByEntryIdsQuery(array $entryIds): array
    {
        $entryIds = self::normalizePositiveIds($entryIds);
        $table = EntriesTable::getTableName();

        if ($entryIds === []) {
            return [
                'sql' => "SELECT id, formId FROM {$table} WHERE 0 = 1",
                'params' => [],
            ];
        }

        $placeholders = implode(',', array_fill(0, count($entryIds), '%d'));

        return [
            'sql' => "SELECT id, formId FROM {$table} WHERE id IN ({$placeholders})",
            'params' => $entryIds,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, int> entryId => formId
     */
    public static function mapEntryIdToFormIdRows(array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $formId = (int) ($row['formId'] ?? 0);
            if ($formId <= 0) {
                continue;
            }
            $map[(int) $row['id']] = $formId;
        }

        return $map;
    }

    /**
     * Multi-row inserts generate IDs spaced by auto_increment_increment,
     * which is > 1 on replication-style setups.
     *
     * @param \wpdb $wpdb
     */
    public static function getAutoIncrementStep($wpdb): int
    {
        $step = (int) $wpdb->get_var('SELECT @@auto_increment_increment');

        return $step > 0 ? $step : 1;
    }

    /**
     * @param \wpdb $wpdb
     * @param int[] $entryIds
     * @return array<int, int> entryId => formId
     * @throws QueryExecutionException
     */
    public static function fetchFormIdsByEntryIds($wpdb, array $entryIds): array
    {
        $entryIds = self::normalizePositiveIds($entryIds);
        if ($entryIds === []) {
            return [];
        }

        $queryParts = self::getFormIdsByEntryIdsQuery($entryIds);
        if ($queryParts['params'] === []) {
            return [];
        }

        $query = $wpdb->prepare($queryParts['sql'], ...$queryParts['params']);
        $rows = $wpdb->get_results($query, ARRAY_A);

        if (!is_array($rows)) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        return self::mapEntryIdToFormIdRows($rows);
    }

    /**
     * Ids of individually trashed entries whose form is active, optionally of one form.
     * LEFT JOIN like the Trash list and its count, so an entry whose form row is gone is
     * emptied too instead of being listed forever.
     *
     * @param \wpdb $wpdb
     * @param string $table Entries table name
     * @param int $formId 0 for every form
     * @return list<int>
     * @throws QueryExecutionException
     */
    public static function fetchTrashedEntryIds($wpdb, string $table, int $formId): array
    {
        $formsTable = FormsTable::getTableName();
        $sql = "SELECT e.id FROM {$table} e
            LEFT JOIN {$formsTable} f ON e.formId = f.id
            WHERE " . TrashQueryHelper::trashedClause('e.' . TrashQueryHelper::COLUMN)
            . ' AND ' . self::getActiveFormClause();

        if ($formId > 0) {
            $sql = (string) $wpdb->prepare($sql . ' AND e.formId = %d', $formId);
        }

        return TrashQueryHelper::fetchIds($wpdb, $sql . ' ORDER BY e.id ASC');
    }

    /**
     * Entry ids for the given forms, including rows sitting in Trash.
     *
     * @param \wpdb $wpdb
     * @param string $table Entries table name
     * @param list<int> $formIds
     * @return list<int>
     * @throws QueryExecutionException
     */
    public static function fetchEntryIdsByFormIds($wpdb, string $table, array $formIds): array
    {
        $formIds = TrashQueryHelper::normalizeIds($formIds);
        if ($formIds === []) {
            return [];
        }

        $entryIds = [];
        foreach (array_chunk($formIds, TrashQueryHelper::ID_CHUNK_SIZE) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '%d'));
            $prepared = $wpdb->prepare(
                "SELECT id FROM {$table} WHERE formId IN ({$placeholders}) ORDER BY id ASC",
                ...$chunk
            );
            if (!is_string($prepared)) {
                throw new QueryExecutionException(
                    BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
                );
            }
            $entryIds = array_merge($entryIds, TrashQueryHelper::fetchIds($wpdb, $prepared));
        }

        return $entryIds;
    }
}
