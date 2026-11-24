<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 */

namespace IvyForms\Repository;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Applies an inclusive calendar-day range as SQL bounds.
 *
 * List queries and filter counts both go through this so the day bounds stay identical.
 */
final class DateRangeQueryFilter
{
    /**
     * The `dateRange` pair from search params as strings, or an empty list when absent.
     *
     * @param array<string, mixed>|null $params
     * @return array<int, string>
     */
    public static function fromParams(?array $params): array
    {
        if (!is_array($params) || !isset($params['dateRange']) || !is_array($params['dateRange'])) {
            return [];
        }

        $dateRange = [];
        foreach (array_values($params['dateRange']) as $value) {
            $dateRange[] = is_scalar($value) ? (string) $value : '';
        }

        return $dateRange;
    }

    /**
     * The range as one SQL condition, for a count that binds different columns per `SUM()`.
     * `1 = 1` with no params when there is no range.
     *
     * @param array<int|string, mixed> $dateRange
     * @return array{sql: string, params: list<string>}
     */
    public static function condition(array $dateRange, string $columnExpression): array
    {
        $clauses = [];
        $params  = [];
        self::apply($dateRange, $columnExpression, $clauses, $params);

        return [
            'sql'    => $clauses === [] ? '1 = 1' : implode(' AND ', $clauses),
            'params' => array_map('strval', $params),
        ];
    }

    /**
     * @param array<int|string, mixed> $dateRange
     * @param array<int, string> $whereClauses
     * @param array<int|string, mixed> $queryParams
     */
    public static function apply(
        array $dateRange,
        string $columnExpression,
        array &$whereClauses,
        array &$queryParams
    ): void {
        if (empty($dateRange[0]) || !is_scalar($dateRange[0])) {
            return;
        }

        $endSource = (!empty($dateRange[1]) && is_scalar($dateRange[1]))
            ? $dateRange[1]
            : $dateRange[0];

        $whereClauses[] = "{$columnExpression} >= %s";
        $queryParams[] = substr((string) $dateRange[0], 0, 10) . ' 00:00:00';

        $whereClauses[] = "{$columnExpression} <= %s";
        $queryParams[] = substr((string) $endSource, 0, 10) . ' 23:59:59';
    }
}
