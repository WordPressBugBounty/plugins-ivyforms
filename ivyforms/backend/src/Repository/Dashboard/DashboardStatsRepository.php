<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Repository\Dashboard;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\SpamEntryQueryHelper;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Class DashboardStatsRepository
 *
 * Aggregate counts over the forms and entries tables for the Dashboard page.
 *
 * @package IvyForms\Repository\Dashboard
 */
class DashboardStatsRepository implements DashboardStatsRepositoryInterface
{
    private string $formsTable;

    private string $entriesTable;

    /** @var \wpdb */
    private $wpdb;

    public function __construct(string $formsTable, string $entriesTable)
    {
        global $wpdb;
        $this->wpdb         = $wpdb;
        $this->formsTable   = $formsTable;
        $this->entriesTable = $entriesTable;
    }

    /**
     * @param list<int>|null $formIds
     * @return int
     * @throws QueryExecutionException
     */
    public function countForms(?array $formIds = null): int
    {
        $scope = $this->buildFormScope('id', $formIds, [$this->activeFormClause()]);
        if ($scope === null) {
            return 0;
        }

        $count = $this->wpdb->get_var(
            $this->prepareScoped("SELECT COUNT(*) FROM {$this->formsTable} {$scope['where']}", $scope['params'])
        );
        $this->assertQuerySucceeded($count);

        return (int) $count;
    }

    /**
     * @param list<int>|null $formIds
     * @return array{total: int, unread: int}
     * @throws QueryExecutionException
     */
    public function getEntryCounts(?array $formIds = null): array
    {
        $scope = $this->buildFormScope('formId', $formIds, $this->activeEntryClauses());
        if ($scope === null) {
            return ['total' => 0, 'unread' => 0];
        }

        $row = $this->wpdb->get_row(
            $this->prepareScoped(
                "SELECT COUNT(*) AS total, COALESCE(SUM(status = 'unread'), 0) AS unread
                FROM {$this->entriesTable} {$scope['where']}",
                $scope['params']
            ),
            ARRAY_A
        );
        $this->assertQuerySucceeded($row);

        return [
            'total'  => (int) ($row['total'] ?? 0),
            'unread' => (int) ($row['unread'] ?? 0),
        ];
    }

    /**
     * @param int $limit
     * @param list<int>|null $formIds
     * @return array<int, int> formId => entry count, ordered by count descending
     * @throws QueryExecutionException
     */
    public function getTopFormIdsByEntryCount(int $limit, ?array $formIds = null): array
    {
        $scope = $this->buildFormScope('formId', $formIds, $this->activeEntryClauses());
        if ($scope === null) {
            return [];
        }

        $params   = $scope['params'];
        $params[] = max(1, $limit);

        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT formId, COUNT(*) AS count FROM {$this->entriesTable} {$scope['where']}
                GROUP BY formId ORDER BY count DESC, formId ASC LIMIT %d",
                ...$params
            ),
            ARRAY_A
        );
        $this->assertQuerySucceeded($rows);

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['formId']] = (int) $row['count'];
        }

        return $counts;
    }

    /**
     * @param list<int> $formIds
     * @param string $currentWeekStart
     * @param string $previousWeekStart
     * @return array<int, array{current: int, previous: int}>
     * @throws QueryExecutionException
     */
    public function getWeeklyEntryCounts(array $formIds, string $currentWeekStart, string $previousWeekStart): array
    {
        $scope = $this->buildFormScope('formId', $formIds, $this->activeEntryClauses());
        if ($scope === null) {
            return [];
        }

        // dateCreated is stored in site time, so the bounds come from PHP in site time too.
        // Older entries count in neither week, so the WHERE skips them instead of scanning every entry.
        $where  = ($scope['where'] === '' ? 'WHERE' : $scope['where'] . ' AND') . ' dateCreated >= %s';
        $params = array_merge(
            [$currentWeekStart, $previousWeekStart, $currentWeekStart],
            $scope['params'],
            [$previousWeekStart]
        );

        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT formId,
                    COALESCE(SUM(dateCreated >= %s), 0) AS currentWeek,
                    COALESCE(SUM(dateCreated >= %s AND dateCreated < %s), 0) AS previousWeek
                FROM {$this->entriesTable} {$where}
                GROUP BY formId",
                ...$params
            ),
            ARRAY_A
        );
        $this->assertQuerySucceeded($rows);

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['formId']] = [
                'current'  => (int) $row['currentWeek'],
                'previous' => (int) $row['previousWeek'],
            ];
        }

        return $counts;
    }

    /**
     * Build the WHERE clause: the given clauses plus the optional `column IN (...)` permission scope.
     *
     * @param string $column
     * @param list<int>|null $formIds
     * @param list<string> $clauses Conditions without params, e.g. the Trash clauses
     * @return array{where: string, params: list<int>}|null Null when the scope contains no forms.
     */
    private function buildFormScope(string $column, ?array $formIds, array $clauses = []): ?array
    {
        $params = [];
        if ($formIds !== null) {
            $formIds = array_values(array_filter(array_map('intval', $formIds), static function (int $id): bool {
                return $id > 0;
            }));
            if ($formIds === []) {
                return null;
            }

            $placeholders = implode(',', array_fill(0, count($formIds), '%d'));
            $clauses[]    = "{$column} IN ({$placeholders})";
            $params       = $formIds;
        }

        return ['where' => $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), 'params' => $params];
    }

    /**
     * Forms in Trash are left out of every dashboard number.
     *
     * @return string
     */
    private function activeFormClause(): string
    {
        return TrashQueryHelper::activeClause(TrashQueryHelper::COLUMN);
    }

    /**
     * Entries in Trash, the entries of a form in Trash and spam entries are left out of every
     * dashboard number.
     *
     * @return list<string>
     */
    private function activeEntryClauses(): array
    {
        return [
            TrashQueryHelper::activeClause(TrashQueryHelper::COLUMN),
            "formId NOT IN (SELECT id FROM {$this->formsTable} WHERE "
                . TrashQueryHelper::trashedClause(TrashQueryHelper::COLUMN) . ')',
            SpamEntryQueryHelper::notSpamClause(),
        ];
    }

    /**
     * `$wpdb->prepare()` rejects calls without placeholders, so skip it for unscoped queries.
     *
     * @param string $sql
     * @param list<int> $params
     * @return string
     */
    private function prepareScoped(string $sql, array $params): string
    {
        if ($params === []) {
            return $sql;
        }

        return $this->wpdb->prepare($sql, ...$params);
    }

    /**
     * @param mixed $result
     * @throws QueryExecutionException
     */
    private function assertQuerySucceeded($result): void
    {
        if ($result === null || $result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_load_dashboard_stats'] . __CLASS__
            );
        }
    }
}
