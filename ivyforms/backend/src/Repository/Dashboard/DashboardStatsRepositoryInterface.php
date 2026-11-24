<?php

namespace IvyForms\Repository\Dashboard;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Read-only aggregates that power the Dashboard page analytics summary.
 *
 * Every method accepts an optional list of form IDs so delegated users only see
 * numbers for the forms they are allowed to manage; null means "all forms".
 */
interface DashboardStatsRepositoryInterface
{
    /**
     * @param list<int>|null $formIds
     * @return int
     */
    public function countForms(?array $formIds = null): int;

    /**
     * @param list<int>|null $formIds
     * @return array{total: int, unread: int}
     */
    public function getEntryCounts(?array $formIds = null): array;

    /**
     * @param int $limit
     * @param list<int>|null $formIds
     * @return array<int, int> formId => entry count, ordered by count descending
     */
    public function getTopFormIdsByEntryCount(int $limit, ?array $formIds = null): array;

    /**
     * Entry counts since `$currentWeekStart`, and from `$previousWeekStart` up to it.
     * Both bounds are site-time `Y-m-d H:i:s`, like `dateCreated`.
     *
     * @param list<int> $formIds
     * @param string $currentWeekStart
     * @param string $previousWeekStart
     * @return array<int, array{current: int, previous: int}>
     */
    public function getWeeklyEntryCounts(array $formIds, string $currentWeekStart, string $previousWeekStart): array;
}
