<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry\Hooks;

use IvyForms\Common\Features\Features;
use IvyForms\Services\Entry\DraftEntryService;

/**
 * Deletes expired Save & Continue drafts once a day. Lite runs it, so abandoned answers are
 * removed on schedule whatever the add-on or license state.
 */
class DraftEntryCleanupHook
{
    private DraftEntryService $draftEntryService;

    public function __construct(DraftEntryService $draftEntryService)
    {
        $this->draftEntryService = $draftEntryService;
    }

    public function register(): void
    {
        add_action(DraftEntryService::CLEANUP_HOOK, [$this, 'purgeExpiredDrafts']);
        add_action('init', [$this, 'scheduleCleanup']);
    }

    public function scheduleCleanup(): void
    {
        if (
            !Features::enabled(DraftEntryService::FEATURE_FLAG)
            || wp_next_scheduled(DraftEntryService::CLEANUP_HOOK) !== false
        ) {
            return;
        }

        wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', DraftEntryService::CLEANUP_HOOK);
    }

    public function purgeExpiredDrafts(): void
    {
        try {
            $this->draftEntryService->purgeExpiredDrafts();
        } catch (\Throwable $exception) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms: expired draft cleanup failed: ' . $exception->getMessage());
            }
        }
    }
}
