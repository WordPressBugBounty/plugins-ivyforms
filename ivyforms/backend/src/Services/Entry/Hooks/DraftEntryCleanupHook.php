<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry\Hooks;

use IvyForms\Common\Features\Features;
use IvyForms\Services\Entry\DraftEntryService;
use IvyForms\Services\Entry\PartialEntryService;

/**
 * Deletes expired partial entries once a day: Save & Continue drafts and entries an add-on
 * stores as not submitted yet with an expiry date. Lite runs it, so unfinished answers are
 * removed on schedule whatever the add-on or license state.
 */
class DraftEntryCleanupHook
{
    private PartialEntryService $partialEntryService;

    public function __construct(PartialEntryService $partialEntryService)
    {
        $this->partialEntryService = $partialEntryService;
    }

    public function register(): void
    {
        add_action(DraftEntryService::CLEANUP_HOOK, [$this, 'purgeExpiredDrafts']);
        add_action('init', [$this, 'scheduleCleanup']);
    }

    public function scheduleCleanup(): void
    {
        if (wp_next_scheduled(DraftEntryService::CLEANUP_HOOK) !== false) {
            return;
        }

        /**
         * Filters whether the daily cleanup of expired partial entries is scheduled. An add-on
         * that stores partial entries with an expiry date turns it on.
         *
         * @since 1.7.0
         *
         * @param bool $enabled True while Save & Continue is on.
         */
        $enabled = apply_filters(
            'ivyforms/entry/partial_cleanup_enabled',
            Features::enabled(DraftEntryService::FEATURE_FLAG)
        );
        if (!$enabled) {
            return;
        }

        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', DraftEntryService::CLEANUP_HOOK);
    }

    public function purgeExpiredDrafts(): void
    {
        try {
            $this->partialEntryService->purgeExpiredDrafts();
        } catch (\Throwable $exception) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms: expired draft cleanup failed: ' . $exception->getMessage());
            }
        }
    }
}
