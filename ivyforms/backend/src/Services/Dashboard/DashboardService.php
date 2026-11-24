<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Dashboard;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Repository\Dashboard\DashboardStatsRepositoryInterface;
use IvyForms\Repository\Form\FormRepositoryInterface;
use IvyForms\Services\Changelog\ChangelogService;
use IvyForms\Services\Usage\UsageTrackingService;

/**
 * Class DashboardService
 *
 * Aggregates the data shown on the IvyForms Dashboard page: analytics summary,
 * top forms, usage-data consent status and plugin update information.
 *
 * @package IvyForms\Services\Dashboard
 */
class DashboardService
{
    public const TOP_FORMS_LIMIT = 3;

    public const CHANGELOG_HIGHLIGHTS_LIMIT = 3;

    private DashboardStatsRepositoryInterface $statsRepository;

    private FormRepositoryInterface $formRepository;

    private UsageTrackingService $usageTrackingService;

    public function __construct(
        DashboardStatsRepositoryInterface $statsRepository,
        FormRepositoryInterface $formRepository,
        UsageTrackingService $usageTrackingService
    ) {
        $this->statsRepository      = $statsRepository;
        $this->formRepository       = $formRepository;
        $this->usageTrackingService = $usageTrackingService;
    }

    /**
     * Build the dashboard overview payload.
     *
     * @param list<int>|null $visibleFormIds Forms the current user may see; null means all forms.
     *
     * @return array<string, mixed>
     * @throws QueryExecutionException
     */
    public function getOverview(?array $visibleFormIds = null): array
    {
        $entryCounts = $this->statsRepository->getEntryCounts($visibleFormIds);

        $overview = [
            'summary'  => [
                'totalForms'    => $this->statsRepository->countForms($visibleFormIds),
                'totalEntries'  => $entryCounts['total'],
                'unreadEntries' => $entryCounts['unread'],
            ],
            'topForms' => $this->getTopForms($visibleFormIds),
            'usageTrackingEnabled' => $this->usageTrackingService->isSettingEnabled(),
            'update'   => $this->getUpdateInfo(),
        ];

        /**
         * Filter the dashboard overview payload so add-ons can enrich it.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - array $overview Dashboard overview payload
         * - list<int>|null $visibleFormIds Forms the current user may see; null means all forms
         *
         * Example usage:
         * add_filter('ivyforms/dashboard/overview', function ($overview, $visibleFormIds) {
         *     return $overview;
         * }, 10, 2);
         */
        return apply_filters('ivyforms/dashboard/overview', $overview, $visibleFormIds);
    }

    /**
     * Top forms by all-time entry count, resolved with their names.
     *
     * @param list<int>|null $visibleFormIds
     *
     * @return list<array{id: int, name: string, entries: int, changePercent: float|null}>
     * @throws QueryExecutionException
     */
    private function getTopForms(?array $visibleFormIds): array
    {
        $countsByFormId = $this->statsRepository->getTopFormIdsByEntryCount(self::TOP_FORMS_LIMIT, $visibleFormIds);
        if ($countsByFormId === []) {
            return [];
        }

        $formIds = array_keys($countsByFormId);
        $namesByFormId = $this->formRepository->getNamesByIds($formIds);
        $now = time();
        $weeklyCounts = $this->statsRepository->getWeeklyEntryCounts(
            $formIds,
            wp_date('Y-m-d H:i:s', $now - WEEK_IN_SECONDS),
            wp_date('Y-m-d H:i:s', $now - 2 * WEEK_IN_SECONDS)
        );

        $topForms = [];
        foreach ($countsByFormId as $formId => $entryCount) {
            // Entries whose form was deleted are not something the user can open; skip them.
            if (!isset($namesByFormId[$formId])) {
                continue;
            }
            $weeks = $weeklyCounts[$formId] ?? ['current' => 0, 'previous' => 0];
            $topForms[] = [
                'id'            => $formId,
                'name'          => $namesByFormId[$formId],
                'entries'       => $entryCount,
                'changePercent' => $this->weekChangePercent($weeks['current'], $weeks['previous']),
            ];
        }

        return $topForms;
    }

    /**
     * Percent change of this week's entries against the previous week.
     * Null when both weeks are empty, so the dashboard can hide the badge.
     */
    private function weekChangePercent(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * Installed vs. available plugin version as reported by the WordPress update checker.
     *
     * @return array{
     *     currentVersion: string,
     *     latestVersion: string,
     *     hasUpdate: bool,
     *     pluginsPageUrl: string,
     *     highlights: list<string>
     * }
     */
    private function getUpdateInfo(): array
    {
        $latestVersion = IVYFORMS_VERSION;

        $updates = get_site_transient('update_plugins');
        if (is_object($updates) && isset($updates->response[IVYFORMS_PLUGIN_SLUG]->new_version)) {
            $latestVersion = (string) $updates->response[IVYFORMS_PLUGIN_SLUG]->new_version;
        }

        $hasUpdate = version_compare($latestVersion, IVYFORMS_VERSION, '>');

        return [
            'currentVersion' => IVYFORMS_VERSION,
            'latestVersion'  => $latestVersion,
            'hasUpdate'      => $hasUpdate,
            'pluginsPageUrl' => admin_url($hasUpdate ? 'plugins.php?plugin_status=upgrade' : 'plugins.php'),
            'highlights'     => $this->getChangelogHighlights(),
        ];
    }

    /**
     * First few changelog lines (features, then improvements, then fixes) for the dashboard card.
     *
     * @return list<string>
     */
    private function getChangelogHighlights(): array
    {
        $changelog = ChangelogService::getChangelogData();
        $highlights = [];
        foreach (['features', 'improvements', 'bugfixes'] as $group) {
            foreach ($changelog[$group] as $item) {
                $text = trim($item['text']);
                if ($text !== '') {
                    $highlights[] = $text;
                }
            }
        }

        return array_slice($highlights, 0, self::CHANGELOG_HIGHLIGHTS_LIMIT);
    }
}
