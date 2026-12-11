<?php

namespace IvyForms\Common\Helpers;

use IvyForms\Services\InstallActions\Migrations\AddPartialEntryColumnsToEntries;

/**
 * SQL pieces and list shaping for Save & Continue draft entries.
 */
class DraftEntryQueryHelper
{
    /**
     * `AND lifecycleStatus = 'submitted'` once the draft columns exist, so counts leave drafts
     * out; empty before that.
     */
    public static function submittedOnlyClause(): string
    {
        return AddPartialEntryColumnsToEntries::isCurrent() ? " AND lifecycleStatus = 'submitted'" : '';
    }

    /**
     * SQL for drafts in their expiring-soon window: between `expiryWarningAt` (set on every save)
     * and `expiresAt`.
     *
     * @return array{sql: string, params: array<int, string>}
     */
    public static function buildExpiringSoonWhere(string $columnPrefix = ''): array
    {
        $now = current_time('mysql');
        $sql = "{$columnPrefix}lifecycleStatus = 'draft'"
            . " AND {$columnPrefix}expiryWarningAt <= %s"
            . " AND {$columnPrefix}expiresAt > %s";

        return ['sql' => $sql, 'params' => [$now, $now]];
    }

    /**
     * Draft / submitted / expiring-soon totals, and one total per add-on status (`lifecycle_0`,
     * `lifecycle_1`, ... in the order of `$addOnStatuses`), in one pass over the entries the other
     * filters select. SELECT placeholders come first, then the WHERE ones.
     *
     * @param array<string, mixed>|null $params
     * @param string[] $addOnStatuses
     * @return array{sql: string, params: array<int, int|string>}
     */
    public static function getLifecycleCountQuery(
        string $table,
        ?array $params,
        string $now,
        array $addOnStatuses = []
    ): array {
        $scope = EntryQueryHelper::buildCountScope($table, $params);
        $addOnStatuses = array_values($addOnStatuses);
        $addOnSums = '';
        foreach (array_keys($addOnStatuses) as $index) {
            $addOnSums .= ", SUM(e.lifecycleStatus = %s) as lifecycle_{$index}";
        }
        // Entries in Trash are not counted, the same as the read/starred badges.
        $sql = "SELECT
            SUM(e.lifecycleStatus = 'draft') as draftCount,
            SUM(e.lifecycleStatus = 'submitted' AND " . SpamEntryQueryHelper::notSpamClause('e.')
            . ") as submittedCount,
            SUM(e.lifecycleStatus = 'draft' AND e.expiryWarningAt <= %s AND e.expiresAt > %s) as expiringSoonCount
            {$addOnSums}
        FROM {$scope['from']} {$scope['where']} AND " . EntryQueryHelper::getActiveEntryClause('e');

        return ['sql' => $sql, 'params' => array_merge([$now, $now], $addOnStatuses, $scope['params'])];
    }

    /**
     * The entries lifecycle filter (`draft`, `expiring_soon` or `submitted`) as one condition on alias `e`.
     *
     * @param array<string, mixed>|null $params
     * @return array{sql: string, params: list<string>}
     */
    public static function lifecycleCondition(?array $params): array
    {
        $lifecycle = (string) ($params['filters']['lifecycleStatus'] ?? '');
        if ($lifecycle === 'expiring_soon') {
            $expiring = self::buildExpiringSoonWhere('e.');

            return ['sql' => '(' . $expiring['sql'] . ')', 'params' => array_values($expiring['params'])];
        }
        if ($lifecycle !== '') {
            return ['sql' => 'e.lifecycleStatus = %s', 'params' => [$lifecycle]];
        }

        return ['sql' => '1 = 1', 'params' => []];
    }

    /**
     * API shape of entry list rows: the resume token hash and the draft progress metadata stay on
     * the server; `hasResumeToken` and `expiringSoon` are added.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    public static function toListRows(array $rows, string $now): array
    {
        return array_map(static function (array $row) use ($now): array {
            $warningAt = (string) ($row['expiryWarningAt'] ?? '');
            $expiresAt = (string) ($row['expiresAt'] ?? '');
            $row['hasResumeToken'] = !empty($row['resumeTokenHash']);
            $row['expiringSoon'] = ($row['lifecycleStatus'] ?? '') === 'draft'
                && $warningAt !== '' && $expiresAt !== '' && $warningAt <= $now && $expiresAt > $now;
            unset($row['resumeTokenHash'], $row['draftMeta'], $row['expiryWarningAt']);

            return $row;
        }, $rows);
    }
}
