<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Common\Helpers;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Features\Features;
use IvyForms\Repository\DateRangeQueryFilter;
use IvyForms\Services\Translations\BackendStrings;

/**
 * SQL building blocks shared by every table with a nullable `dateTrashed` column.
 * `NULL` means active; a timestamp means the row sits in Trash.
 *
 * Trash is on only while the `trash` release flag is on and {@see TrashSchemaMigrations} has added
 * the column and its index on both tables ({@see self::isTrashEnabled()}). Otherwise every row reads
 * as active and trash writes are refused, exactly as before Trash existed: a site updated without
 * reactivation keeps working, and rows trashed while the flag was on show up again when it is off.
 */
class TrashQueryHelper
{
    public const COLUMN = 'dateTrashed';

    /**
     * Set by {@see TrashSchemaMigrations::run()} once forms and entries have the column and index.
     */
    public const SCHEMA_READY_OPTION = 'ivyforms_trash_schema_ready';

    /**
     * One non-autoloaded option per form whose permanent delete has started and not finished yet
     * ({@see \IvyForms\Services\Form\FormDeletionMarks}). Per form, so two requests deleting
     * different forms never overwrite each other's mark.
     */
    public const DELETING_FORM_OPTION_PREFIX = 'ivyforms_form_deleting_';

    /**
     * Upper bound for one `IN (...)` list so Empty Trash never builds an unbounded statement.
     */
    public const ID_CHUNK_SIZE = 200;

    /**
     * Seconds one Delete permanently / Empty Trash / Trash All request works before it stops between chunks
     * and leaves the rest to the next request, so a large Trash never runs into the PHP or proxy timeout.
     */
    private const DELETE_TIME_BUDGET = 20;

    /**
     * When a permanent delete started now has to stop: the time budget, or half of a lower
     * `max_execution_time`, so the chunk that is running when it passes still has room to finish.
     *
     * @return float Unix timestamp with microseconds, comparable to microtime(true)
     */
    public static function deleteDeadline(): float
    {
        $budget        = self::DELETE_TIME_BUDGET;
        $executionTime = (int) ini_get('max_execution_time');
        if ($executionTime > 0) {
            $budget = min($budget, max(1, intdiv($executionTime, 2)));
        }

        return microtime(true) + $budget;
    }

    /**
     * Drop non-scalar entries and non-positive ids before anything reaches a placeholder.
     *
     * @param array<mixed> $ids
     * @return list<int>
     */
    public static function normalizeIds(array $ids): array
    {
        $positiveIds = array_filter(
            array_map('intval', array_filter($ids, 'is_scalar')),
            static function (int $id): bool {
                return $id > 0;
            }
        );

        return array_values(array_unique($positiveIds));
    }

    /**
     * @return bool True once both tables have the `dateTrashed` column and index
     */
    public static function isSchemaReady(): bool
    {
        return (bool) get_option(self::SCHEMA_READY_OPTION, false);
    }

    /**
     * Whether Trash is on: the `trash` release flag is on and the schema is ready.
     * Delete moves forms and entries to Trash only then; otherwise it deletes them outright.
     */
    public static function isTrashEnabled(): bool
    {
        return Features::enabled('trash') && self::isSchemaReady();
    }

    /**
     * WHERE fragment for rows not in Trash. Matches every row while Trash is off.
     *
     * @param string $column Qualified column, e.g. `dateTrashed` or `e.dateTrashed`
     * @return string
     */
    public static function activeClause(string $column): string
    {
        return self::isTrashEnabled() ? $column . ' IS NULL' : '1 = 1';
    }

    /**
     * WHERE fragment for rows in Trash. Matches no row while Trash is off.
     *
     * @param string $column Qualified column, e.g. `dateTrashed` or `e.dateTrashed`
     * @return string
     */
    public static function trashedClause(string $column): string
    {
        return self::isTrashEnabled() ? $column . ' IS NOT NULL' : '1 = 0';
    }

    /**
     * @param array<string, mixed>|null $params Sanitized search params
     * @return bool True when the caller asked for the Trash view
     */
    public static function isTrashFilter(?array $params): bool
    {
        return (int) ($params['filters']['trashed'] ?? 0) === 1;
    }

    /**
     * WHERE fragment that splits the list into Trash view or active view, never both.
     *
     * @param string $column Qualified column, e.g. `dateTrashed` or `e.dateTrashed`
     * @param array<string, mixed>|null $params
     * @return string
     */
    public static function visibilityClause(string $column, ?array $params): string
    {
        return self::isTrashFilter($params) ? self::trashedClause($column) : self::activeClause($column);
    }

    /**
     * Column the date-range filter binds to: the trash date in the Trash view, otherwise `$defaultColumn`.
     *
     * @param string $trashColumn Qualified `dateTrashed` column
     * @param string $defaultColumn Qualified column used outside the Trash view
     * @param array<string, mixed>|null $params
     * @return string
     */
    public static function dateFilterColumn(string $trashColumn, string $defaultColumn, ?array $params): string
    {
        return self::isTrashFilter($params) && self::isTrashEnabled() ? $trashColumn : $defaultColumn;
    }

    /**
     * `SUM()` columns of a filter-count query. Each badge counts active rows created in the date
     * range; `trashCount` counts rows trashed in it, the same rows the Trash view lists.
     *
     * @param array<string, string> $badges Result alias => condition, e.g. `readTrueCount` => `e.status = 'read'`
     * @param string $trashColumn Qualified `dateTrashed` column
     * @param string $createdColumn Qualified `dateCreated` column
     * @param array<int|string, mixed> $dateRange
     * @param array{sql: string, params: list<string>}|null $badgeScope Extra condition for the badges
     *        only, e.g. the entries lifecycle filter; `trashCount` ignores it
     * @return array{sql: string, params: list<string>} Params of the SELECT list, in order
     */
    public static function filterCountColumns(
        array $badges,
        string $trashColumn,
        string $createdColumn,
        array $dateRange,
        ?array $badgeScope = null
    ): array {
        $badgeScope = $badgeScope ?? ['sql' => '1 = 1', 'params' => []];
        $created = DateRangeQueryFilter::condition($dateRange, $createdColumn);
        // The column is only read once Trash is on; until then trashCount is 0 anyway.
        $trashed = DateRangeQueryFilter::condition(
            $dateRange,
            self::isTrashEnabled() ? $trashColumn : $createdColumn
        );
        $active  = self::activeClause($trashColumn);

        $columns = [];
        $params  = [];
        foreach ($badges as $alias => $condition) {
            $columns[] = "SUM({$condition} AND {$badgeScope['sql']} AND {$active} AND {$created['sql']}) as {$alias}";
            $params    = array_merge($params, $badgeScope['params'], $created['params']);
        }
        $columns[] = 'SUM(' . self::trashedClause($trashColumn) . " AND {$trashed['sql']}) as trashCount";

        return [
            'sql'    => implode(",\n            ", $columns),
            'params' => array_merge($params, $trashed['params']),
        ];
    }

    /**
     * Stamp or clear `dateTrashed` for the given ids in chunks. Only rows whose state changes
     * are touched: trashing skips rows already in Trash (their date stays), restoring skips active rows.
     *
     * @param \wpdb $wpdb
     * @param string $table
     * @param list<int> $ids Already normalized
     * @param string|null $dateTrashed `null` writes `NULL`
     * @return list<int> Ids whose state changed, for the after_trash / after_restore hooks
     * @throws QueryExecutionException
     */
    public static function setDateTrashed($wpdb, string $table, array $ids, ?string $dateTrashed): array
    {
        if ($ids === []) {
            return [];
        }

        if (!self::isTrashEnabled()) {
            throw new QueryExecutionException(
                BackendStrings::getAllFormsStrings()['unable_to_save_data'] . $table
            );
        }

        $column      = '`' . self::COLUMN . '`';
        $setClause   = $column . ' = NULL';
        $setParams   = [];
        $stateClause = $column . ' IS NOT NULL';
        if ($dateTrashed !== null) {
            $setClause   = $column . ' = %s';
            $setParams   = [$dateTrashed];
            $stateClause = $column . ' IS NULL';
        }

        $changedIds = [];
        foreach (array_chunk($ids, self::ID_CHUNK_SIZE) as $chunk) {
            $chunkIds = self::fetchIds($wpdb, $wpdb->prepare(
                "SELECT id FROM {$table} WHERE id IN (" . self::placeholders($chunk) . ") AND {$stateClause}",
                ...$chunk
            ));
            if ($chunkIds === []) {
                continue;
            }

            $idList = self::placeholders($chunkIds);
            $result = $wpdb->query($wpdb->prepare(
                "UPDATE {$table} SET {$setClause} WHERE id IN ({$idList}) AND {$stateClause}",
                ...array_merge($setParams, $chunkIds)
            ));
            if ($result === false) {
                throw new QueryExecutionException(
                    BackendStrings::getAllFormsStrings()['unable_to_save_data'] . $table
                );
            }
            $changedIds = array_merge($changedIds, $chunkIds);
        }

        return $changedIds;
    }

    /**
     * Keep the ids whose row sits in Trash, in chunks. Keeps none while Trash is off.
     *
     * @param \wpdb $wpdb
     * @param string $table
     * @param list<int> $ids Already normalized
     * @return list<int>
     * @throws QueryExecutionException
     */
    public static function filterTrashedIds($wpdb, string $table, array $ids): array
    {
        if ($ids === [] || !self::isTrashEnabled()) {
            return [];
        }

        $trashedIds = [];
        foreach (array_chunk($ids, self::ID_CHUNK_SIZE) as $chunk) {
            $trashedIds = array_merge($trashedIds, self::fetchIds($wpdb, $wpdb->prepare(
                "SELECT id FROM {$table} WHERE id IN (" . self::placeholders($chunk) . ') AND `'
                    . self::COLUMN . '` IS NOT NULL',
                ...$chunk
            )));
        }

        return $trashedIds;
    }

    /**
     * @param list<int> $ids
     * @return string One `%d` placeholder per id
     */
    private static function placeholders(array $ids): string
    {
        return implode(',', array_fill(0, count($ids), '%d'));
    }

    /**
     * Run a single-column id query and return the ids as integers.
     *
     * @param \wpdb $wpdb
     * @param string $sql Fully prepared statement selecting one integer column
     * @return list<int>
     * @throws QueryExecutionException
     */
    public static function fetchIds($wpdb, string $sql): array
    {
        $rows = $wpdb->get_col($sql);
        // get_col() returns an empty array when the query fails, so the error is read too.
        if (!is_array($rows) || $wpdb->last_error !== '') {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        return array_map('intval', $rows);
    }
}
