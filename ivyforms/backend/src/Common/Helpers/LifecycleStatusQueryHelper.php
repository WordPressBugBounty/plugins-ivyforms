<?php

namespace IvyForms\Common\Helpers;

/**
 * SQL fragments on the lifecycle status of entries.
 */
class LifecycleStatusQueryHelper
{
    /**
     * Condition leaving out entries in the given lifecycle statuses (entries table alias `e`).
     * Appends its values to $params; empty for an empty list.
     *
     * @param string[] $statuses
     * @param array<int, int|string> $params
     */
    public static function ignoredClause(array $statuses, array &$params): string
    {
        if ($statuses === []) {
            return '';
        }

        $params = array_merge($params, array_values($statuses));

        return ' AND e.lifecycleStatus NOT IN (' . implode(', ', array_fill(0, count($statuses), '%s')) . ')';
    }
}
