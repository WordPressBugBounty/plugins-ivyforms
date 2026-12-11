<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry\Hooks;

use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Services\Entry\EntryRetentionService;

/**
 * Runs the automatic deletion of old entries once a day. A run that the time budget cuts
 * short continues a minute later, so a large backlog is spread over several cron requests.
 */
class EntryRetentionHook
{
    private const CONTINUE_AFTER_SECONDS = 60;

    private EntryRetentionService $entryRetentionService;

    public function __construct(EntryRetentionService $entryRetentionService)
    {
        $this->entryRetentionService = $entryRetentionService;
    }

    public function register(): void
    {
        add_action(EntryRetentionService::CLEANUP_HOOK, [$this, 'deleteOldEntries']);
        add_action(EntryRetentionService::CONTINUE_HOOK, [$this, 'deleteOldEntries']);
        add_action('init', [$this, 'scheduleCleanup']);
    }

    public function scheduleCleanup(): void
    {
        $isScheduled = wp_next_scheduled(EntryRetentionService::CLEANUP_HOOK) !== false;

        if (!EntryRetentionService::isEnabled()) {
            // The flag went off after the event was scheduled: leave nothing behind.
            if ($isScheduled) {
                wp_clear_scheduled_hook(EntryRetentionService::CLEANUP_HOOK);
                wp_clear_scheduled_hook(EntryRetentionService::CONTINUE_HOOK);
            }

            return;
        }

        if (!$isScheduled) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', EntryRetentionService::CLEANUP_HOOK);
        }
    }

    public function deleteOldEntries(): void
    {
        // An event scheduled while the flag was on must not delete anything once it is off.
        if (!EntryRetentionService::isEnabled()) {
            return;
        }

        try {
            $result = $this->entryRetentionService->deleteOldEntries(TrashQueryHelper::deleteDeadline());
        } catch (\Throwable $exception) {
            // The forms could not be read: the Privacy settings tell the admin, the log tells why.
            update_option(EntryRetentionService::RUN_FAILED_OPTION, time(), false);
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms: automatic deletion of old entries failed: ' . $exception->getMessage());
            }

            return;
        }

        if (!$result['done'] && wp_next_scheduled(EntryRetentionService::CONTINUE_HOOK) === false) {
            wp_schedule_single_event(
                time() + self::CONTINUE_AFTER_SECONDS,
                EntryRetentionService::CONTINUE_HOOK
            );
        }
    }
}
