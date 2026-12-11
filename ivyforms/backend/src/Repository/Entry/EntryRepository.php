<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Repository\Entry;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\DraftEntryQueryHelper;
use IvyForms\Common\Helpers\EntryBatchUpdater;
use IvyForms\Common\Helpers\EntryQueryHelper;
use IvyForms\Common\Helpers\PartialLifecycleHelper;
use IvyForms\Common\Helpers\SpamEntryQueryHelper;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Factory\Entry\EntryFactory;
use IvyForms\Repository\AbstractRepository;
use IvyForms\Repository\VisibleFormIdsQueryFilter;
use IvyForms\Services\InstallActions\DB\Entry\EntriesTable;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable as EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Form\FormsTable;
use IvyForms\Services\InstallActions\Migrations\AddPartialEntryColumnsToEntries;
use IvyForms\Services\Translations\BackendStrings;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class EntryRepository extends AbstractRepository implements EntryRepositoryInterface
{
    public const FACTORY = EntryFactory::class;

    // Column constants
    public const COLUMN_STATUS = 'status';
    public const COLUMN_STARRED = 'starred';
    public const COLUMN_DATE_TRASHED = TrashQueryHelper::COLUMN;

    /**
     * Column the date-range filter binds to for the current search (see buildWhereClauses()).
     */
    private string $dateColumn = 'e.dateCreated';

    /**
     * Add entry to the database
     *
     * @param Entry $entity
     *
     * @return int
     *
     * @throws QueryExecutionException
     */
    public function add($entity): int
    {
        $data = $entity->toArray(true);

        $dateCreated = !empty($data['dateCreated']) ? (string)$data['dateCreated'] : current_time('mysql');
        $dateEdited = !empty($data['dateEdited']) ? (string)$data['dateEdited'] : $dateCreated;

        $row = [
            'formId'        => $data['formId'],
            'userId'        => $data['userId'],
            'dateCreated'   => $dateCreated,
            'dateEdited'    => $dateEdited,
            'status'        => $data['status'],
            'ipAddress'     => $data['ipAddress'],
            'userAgent'     => $data['userAgent'],
            'sourceURL'     => $data['sourceURL'],
            'starred'       => $data['starred'] ? 1 : 0,
        ];
        $formats = ['%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d'];

        // A submitted row keeps the column defaults, so it saves even before the draft columns exist.
        if ($entity->isPartial()) {
            $row += DraftEntryRepository::lifecycleColumns($data);
            $formats = array_merge($formats, ['%s', '%s', '%s', '%s', '%s']);
        }

        $result = $this->wpdb->insert($this->table, $row, $formats);

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_to_add_data'] . __CLASS__
            );
        }

        return $this->wpdb->insert_id;
    }

    /**
     * Update entry in the database
     *
     * @param int  $id
     * @param Entry $entity
     *
     * @return bool
     *
     * @throws QueryExecutionException
     */
    public function update(int $id, $entity): bool
    {
        $result = $this->wpdb->update(
            $this->table,
            [
                'dateEdited'  => current_time('mysql'),
            ],
            ['id' => $id],
            ['%s'],
            ['%d']
        );

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_update_data'] . __CLASS__
            );
        }

        return (bool)$result;
    }

    /**
     * Update the starred status of an entry.
     *
     * @param int $entryId
     * @param bool $value
     *
     * @return void
     * @throws QueryExecutionException
     */
    public function updateEntryStarred(int $entryId, bool $value): void
    {
        $result = $this->wpdb->update(
            $this->table,
            [
                'starred' => $value ? 1 : 0,
                'dateEdited' => current_time('mysql'),
            ],
            ['id' => $entryId],
            ['%d', '%s'],
            ['%d']
        );

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_update_starred'] . __CLASS__
            );
        }
    }

    /**
     * Update the status of an entry.
     *
     * @param int $entryId
     * @param string $status
     *
     * @return void
     * @throws QueryExecutionException
     */
    public function updateEntryStatus(int $entryId, string $status): void
    {
        $result = $this->wpdb->update(
            $this->table,
            [
                'status' => $status,
                'dateEdited' => current_time('mysql'),
            ],
            ['id' => $entryId],
            ['%s', '%s'],
            ['%d']
        );

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_update_status'] . __CLASS__
            );
        }
    }

    /**
     * Search for entries with extended logic (field value, form name) and return paginated results with meta.
     *
     * @param array<string, mixed>|null $params
     * @return array<mixed>
     * @throws InvalidArgumentException|QueryExecutionException
     */
    public function search(?array $params): array
    {
        $params = $this->applyDefaultLifecycleScope($params);
        $queryParams = [];
        $whereClauses = $this->buildWhereClauses($params, $queryParams);

        // Always join entry fields and forms for search/filter/sort
        $entriesTable = EntriesTable::getTableName();
        $join = EntryQueryHelper::getEntryJoinClause();
        $formsTable = FormsTable::getTableName();

        // Sorting
        $sortableColumns = $this->getSortableColumns();
        $sortBy = $params['orderBy'] ?? 'id';
        $order = strtolower($params['order'] ?? 'asc') === 'asc' ? 'ASC' : 'DESC';
        // Map 'formName' to 'f.name' for sorting
        $sortColumn = 'e.id';
        if ($sortBy === 'formName') {
            $sortColumn = 'f.name';
        } elseif (in_array($sortBy, $sortableColumns, true)) {
            $sortColumn = 'e.' . $sortBy;
        }

        // Pagination
        $page = max(($params['page'] ?? 1), 1);
        $perPage = $params['perPage'] ?? 10;
        $queryBuild = EntryQueryHelper::buildEntrySelectQuery(
            $entriesTable,
            $join,
            $whereClauses,
            $sortColumn,
            $order,
            $queryParams,
            $perPage,
            $page
        );
        $sql = $queryBuild['sql'];
        $mainParams = $queryBuild['params'];
        $results = $this->wpdb->get_results($this->wpdb->prepare($sql, $mainParams), ARRAY_A);
        if ($results === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_search_entries'] . __CLASS__
            );
        }

        // Total count for pagination meta (exclude LIMIT/OFFSET)
        $countSql = "SELECT COUNT(DISTINCT e.id) FROM {$entriesTable} e $join WHERE {$whereClauses}";
        // The unfiltered Trash view has no placeholders, and prepare() warns on a query without any.
        if ($queryParams !== []) {
            $countSql = $this->wpdb->prepare($countSql, $queryParams);
        }
        $total = (int)$this->wpdb->get_var($countSql);

        // Fetch form names for all unique formIds in the results
        $formIdToName = [];
        $formNamesQuery = EntryQueryHelper::getFormNamesByIdsQuery($results, $formsTable);
        if (!empty($formNamesQuery['sql'])) {
            $formRows = $this->wpdb->get_results(
                $this->wpdb->prepare($formNamesQuery['sql'], $formNamesQuery['params']),
                ARRAY_A
            );
            if ($formRows === null) {
                throw new QueryExecutionException(
                    BackendStrings::getExceptionStrings()['unable_get_form_names'] . __CLASS__
                );
            }
            foreach ($formRows as $row) {
                $formIdToName[$row['id']] = $row['name'];
            }
        }

        return [
            'data' => DraftEntryQueryHelper::toListRows($results, current_time('mysql')),
            'meta' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
            ],
            'formIdToName' => $formIdToName,
        ];
    }

    /**
     * Override addSearchClauses to use EntryQueryHelper for search WHERE clause construction.
     */
    protected function addSearchClauses(?array $params, array &$whereClauses, array &$queryParams): void
    {
        $searchResult = EntryQueryHelper::buildSearchWhereClause($params);
        if ($searchResult['where']) {
            $whereClauses[] = $searchResult['where'];
            $queryParams = array_merge($queryParams, $searchResult['params']);
        }
    }

    /**
     * Override addFilterClauses to use EntryQueryHelper for filter WHERE clause construction.
     * @param array<string, mixed>|null $params
     */
    protected function addFilterClauses(?array $params, array &$whereClauses, array &$queryParams): void
    {
        $filterableColumns = $this->getFilterableColumns();
        $filterResult = EntryQueryHelper::buildFilterWhereClause($params, $filterableColumns);
        if (!empty($filterResult['where'])) {
            $whereClauses = array_merge($whereClauses, $filterResult['where']);
            // Ensure all values are strings
            $queryParams = array_merge($queryParams, array_map('strval', $filterResult['params']));
        }

        // Entries travel with their form: a trashed form's entries are listed nowhere,
        // not even in the entries Trash view, which holds only individually trashed rows.
        $whereClauses[] = EntryQueryHelper::getActiveFormClause();
        $whereClauses[] = TrashQueryHelper::visibilityClause('e.' . self::COLUMN_DATE_TRASHED, $params);

        // Spam shows only when asked for; a read or unread filter already leaves it out. The Trash
        // view lists every trashed entry, spam too.
        $trashView = TrashQueryHelper::isTrashEnabled() && TrashQueryHelper::isTrashFilter($params);
        if (($params['filters']['status'] ?? '') === '' && !$trashView) {
            $whereClauses[] = SpamEntryQueryHelper::notSpamClause('e.');
        }

        VisibleFormIdsQueryFilter::apply($params, $whereClauses, $queryParams, 'e.formId');
    }

    /**
     * In the Trash view the date range filters by the day the entry was trashed.
     *
     * @param array<string, mixed>|null $params
     * @param array<int|string, mixed> $queryParams
     * @return string
     */
    protected function buildWhereClauses(?array $params, array &$queryParams): string
    {
        $this->dateColumn = TrashQueryHelper::dateFilterColumn(
            'e.' . self::COLUMN_DATE_TRASHED,
            'e.dateCreated',
            $params
        );

        return parent::buildWhereClauses($params, $queryParams);
    }

    /**
     * Get the columns that can be searched in the database (including virtual columns for search).
     *
     * @return array<string>
     */
    protected function getSearchableColumns(): array
    {
        return [
            'id',
            'formId',
            'fieldValue',   // virtual, from EntryFields table
            'name',         // virtual, from Forms table
        ];
    }

    /**
     * Get filterable columns
     *
     * @return array<string>
     */
    protected function getFilterableColumns(): array
    {
        return ['starred', 'status', 'formId', 'userId', 'lifecycleStatus'];
    }

    /**
     * Get sortable columns
     *
     * @return array<string>
     */
    protected function getSortableColumns(): array
    {
        return ['id', 'dateCreated', 'formName'];
    }

    /**
     * Get the date column
     *
     * @return string
     */
    protected function getDateColumn(): string
    {
        return $this->dateColumn;
    }

    /**
     * @param int $entryId
     *
     * @return bool
     * @throws QueryExecutionException
     */
    public function exists(int $entryId): bool
    {
        $query = $this->wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table} WHERE id = %d",
            $entryId
        );

        $count = $this->wpdb->get_var($query);
        if ($count === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }
        return (int)$count > 0;
    }

    /**
     * Get the count of entries for a specific form.
     *
     * @param int $formId
     * @return int
     * @throws QueryExecutionException
     */
    public function getCountByFormId(int $formId): int
    {
        $queryData = EntryQueryHelper::getCountByFormIdQuery($this->table, $formId);
        $query = $this->wpdb->prepare($queryData['sql'], $queryData['params']);
        $count = $this->wpdb->get_var($query);
        if ($count === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }
        return (int)$count;
    }

    /**
     * Lists and counts show submitted entries unless the caller asks for `draft`, `expiring_soon` or
     * `submitted`, so drafts never reach callers that expect submissions (exports, add-ons). Before
     * the draft columns exist there is nothing to scope. The Trash view lists every trashed entry,
     * drafts too, so a deleted draft can still be restored or deleted permanently.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, mixed>
     */
    private function applyDefaultLifecycleScope(?array $params): array
    {
        $params = $params ?? [];
        $filters = isset($params['filters']) && is_array($params['filters'])
            ? $params['filters']
            : [];

        $trashListsAll = empty($filters['lifecycleStatus'])
            && TrashQueryHelper::isTrashEnabled()
            && TrashQueryHelper::isTrashFilter($params);
        if (!AddPartialEntryColumnsToEntries::isCurrent() || $trashListsAll) {
            unset($filters['lifecycleStatus']);
        } elseif (empty($filters['lifecycleStatus'])) {
            $filters['lifecycleStatus'] = Entry::LIFECYCLE_SUBMITTED;
        }

        $params['filters'] = $filters;

        return $params;
    }

    /**
     * Get the count of entries for the filter dropdown.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, int>
     * @throws QueryExecutionException
     */
    public function getFilterCount(?array $params = null): array
    {
        // The badges count the same rows in both views; only the Trash list widens to drafts.
        if (isset($params['filters']) && is_array($params['filters'])) {
            unset($params['filters']['trashed']);
        }
        $params = $this->applyDefaultLifecycleScope($params);
        $queryData = EntryQueryHelper::getFilterCountQuery($this->table, $params);
        $sqlToRun = $queryData['sql'];
        if ($queryData['params'] !== []) {
            $sqlToRun = $this->wpdb->prepare($queryData['sql'], ...$queryData['params']);
        }
        $result = $this->wpdb->get_row($sqlToRun, ARRAY_A);
        if ($result === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_search_entries'] . __CLASS__
            );
        }
        return array_map('intval', $result);
    }

    /**
     * @param list<int> $entryIds
     * @param string|null $dateTrashed
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function setDateTrashed(array $entryIds, ?string $dateTrashed): array
    {
        return TrashQueryHelper::setDateTrashed(
            $this->wpdb,
            $this->table,
            TrashQueryHelper::normalizeIds($entryIds),
            $dateTrashed
        );
    }

    /**
     * @param int $formId
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function getTrashedIds(int $formId = 0): array
    {
        return EntryQueryHelper::fetchTrashedEntryIds($this->wpdb, $this->table, $formId);
    }

    /**
     * @param list<int> $entryIds
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function filterTrashedIds(array $entryIds): array
    {
        return TrashQueryHelper::filterTrashedIds(
            $this->wpdb,
            $this->table,
            TrashQueryHelper::normalizeIds($entryIds)
        );
    }

    /**
     * @param int $formId
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function getActiveSubmittedIdsByFormId(int $formId): array
    {
        $sql    = "SELECT id FROM {$this->table} WHERE formId = %d AND "
            . TrashQueryHelper::activeClause(self::COLUMN_DATE_TRASHED);
        $params = [$formId];
        // Before the draft columns exist every entry is a submitted one.
        if (AddPartialEntryColumnsToEntries::isCurrent()) {
            $sql     .= ' AND lifecycleStatus = %s';
            $params[] = Entry::LIFECYCLE_SUBMITTED;
        }

        return TrashQueryHelper::fetchIds($this->wpdb, $this->wpdb->prepare($sql, ...$params));
    }

    /**
     * Draft, submitted and expiring-soon totals for the lifecycle filter, in one pass. The active
     * lifecycle filter does not narrow them; every other filter does.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, mixed> `draftCount`, `submittedCount`, `expiringSoonCount`, and
     *                              `lifecycleCounts` with one total per add-on status
     * @throws QueryExecutionException
     */
    public function getLifecycleCounts(?array $params = null): array
    {
        $counts = ['draftCount' => 0, 'submittedCount' => 0, 'expiringSoonCount' => 0];
        $addOnStatuses = array_keys(PartialLifecycleHelper::knownStatuses());
        $addOnCounts = array_fill_keys($addOnStatuses, 0);
        if (!AddPartialEntryColumnsToEntries::isCurrent()) {
            return $counts + ['lifecycleCounts' => $addOnCounts];
        }

        $queryData = DraftEntryQueryHelper::getLifecycleCountQuery(
            $this->table,
            $params,
            current_time('mysql'),
            $addOnStatuses
        );
        $result = $this->wpdb->get_row($this->wpdb->prepare($queryData['sql'], ...$queryData['params']), ARRAY_A);
        if ($result === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_search_entries'] . __CLASS__
            );
        }

        foreach (array_keys($counts) as $key) {
            $counts[$key] = (int) ($result[$key] ?? 0);
        }
        foreach ($addOnStatuses as $index => $status) {
            $addOnCounts[$status] = (int) ($result['lifecycle_' . $index] ?? 0);
        }

        return $counts + ['lifecycleCounts' => $addOnCounts];
    }

    /**
     * Get entry fields for the given entries.
     *
     * @param array<int, array<string, mixed>> $entries
     * @return array<mixed>
     *
     * @throws QueryExecutionException|InvalidArgumentException
     */
    public function getEntryFields(array $entries): array
    {
        $queryData = EntryQueryHelper::getEntryFieldsQuery($entries);
        if (empty($queryData['sql'])) {
            return [];
        }
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare($queryData['sql'], $queryData['params']),
            ARRAY_A
        );
        if ($results === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_get_entry_fields'] . __CLASS__
            );
        }
        return $results;
    }

    /**
     * Get the count of entries for multiple form IDs.
     *
     * @param int[] $formIds
     * @return array<int, int> formId => count
     * @throws QueryExecutionException
     * @throws InvalidArgumentException
     */
    public function getEntryCountByFormIds(array $formIds): array
    {
        $queryData = EntryQueryHelper::getEntryCountByFormIdsQuery($formIds);
        if (empty($queryData['sql'])) {
            return [];
        }
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare($queryData['sql'], $queryData['params']),
            ARRAY_A
        );
        if ($results === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_search_entries'] . __CLASS__
            );
        }
        $counts = [];
        foreach ($results as $row) {
            $counts[(int)$row['formId']] = (int)$row['count'];
        }
        // Forms without entries are not in the GROUP BY result; report them as 0.
        return $counts + array_fill_keys($queryData['formIds'], 0);
    }

    /**
     * Resolve owning form IDs for the given entry IDs in a single query.
     *
     * @param int[] $entryIds
     * @return array<int, int> entryId => formId
     * @throws QueryExecutionException
     */
    public function getFormIdsByEntryIds(array $entryIds): array
    {
        return EntryQueryHelper::fetchFormIdsByEntryIds($this->wpdb, $entryIds);
    }

    /**
     * @param list<int> $formIds
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function getIdsByFormIds(array $formIds): array
    {
        return EntryQueryHelper::fetchEntryIdsByFormIds($this->wpdb, $this->table, $formIds);
    }

    /**
     * @param int $formId
     * @param string $createdBefore
     * @param int $limit
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function getSubmittedIdsCreatedBefore(int $formId, string $createdBefore, int $limit): array
    {
        if ($formId <= 0 || $limit <= 0) {
            return [];
        }

        $sql    = "SELECT id FROM {$this->table} WHERE formId = %d AND dateCreated < %s";
        $params = [$formId, $createdBefore];
        // Before the draft columns exist every entry is a submitted one.
        if (AddPartialEntryColumnsToEntries::isCurrent()) {
            $sql     .= ' AND lifecycleStatus = %s';
            $params[] = Entry::LIFECYCLE_SUBMITTED;
        }
        $sql     .= ' ORDER BY id ASC LIMIT %d';
        $params[] = $limit;

        return TrashQueryHelper::fetchIds($this->wpdb, $this->wpdb->prepare($sql, ...$params));
    }

    /**
     * Submitted entries, in Trash or not, with $value in one of the fields, ignoring case and
     * surrounding spaces.
     *
     * @param list<int> $fieldIds
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function getSubmittedIdsByFieldValue(array $fieldIds, string $value, int $limit, int $offset = 0): array
    {
        $fieldIds = EntryQueryHelper::normalizePositiveIds($fieldIds);
        $value    = trim($value);
        if ($fieldIds === [] || $value === '' || $limit <= 0) {
            return [];
        }

        $entryFieldsTable = EntryFieldsTable::getTableName();
        $placeholders     = implode(',', array_fill(0, count($fieldIds), '%d'));
        $sql              = "SELECT DISTINCT e.id FROM {$this->table} e
            INNER JOIN {$entryFieldsTable} ef ON ef.entryId = e.id
            WHERE ef.fieldId IN ({$placeholders}) AND LOWER(TRIM(ef.fieldValue)) = LOWER(%s)";
        $params           = array_merge($fieldIds, [$value]);
        // Before the draft columns exist every entry is a submitted one.
        if (AddPartialEntryColumnsToEntries::isCurrent()) {
            $sql     .= ' AND e.lifecycleStatus = %s';
            $params[] = Entry::LIFECYCLE_SUBMITTED;
        }
        $sql     .= ' ORDER BY e.id ASC LIMIT %d OFFSET %d';
        $params[] = $limit;
        $params[] = max(0, $offset);

        return TrashQueryHelper::fetchIds($this->wpdb, $this->wpdb->prepare($sql, ...$params));
    }

    /**
     * Get allowed columns for bulk update operations
     *
     * @return string[]
     */
    protected function getAllowedBulkUpdateColumns(): array
    {
        return [
            self::COLUMN_STARRED,
            self::COLUMN_STATUS,
        ];
    }

    /**
     * Bulk read/star skips entries in Trash: they keep the state they get back on Restore.
     *
     * @return string
     */
    protected function bulkUpdateScopeClause(): string
    {
        return ' AND ' . TrashQueryHelper::activeClause(self::COLUMN_DATE_TRASHED);
    }
}
