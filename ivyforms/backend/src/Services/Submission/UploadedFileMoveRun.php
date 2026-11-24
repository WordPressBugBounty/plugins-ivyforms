<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use WP_Upgrader;

/**
 * Runs one batch of moving entry uploads between the public uploads tree and private
 * storage (UploadedFileLegacyImporter, UploadedFilePublicRestore): a few seconds on an
 * admin page, longer in WP-cron, one request at a time. A batch that stops with files
 * left schedules a WP-cron event that runs the next one, so a large move is spread over
 * many requests instead of timing one out.
 */
final class UploadedFileMoveRun
{
    public const DONE = 'done';

    public const MORE = 'more';

    public const RETRY = 'retry';

    /**
     * WP_Upgrader lock (an option, so a database without MySQL user locks works too),
     * shared by both directions so they never move the same files at once.
     */
    public const LOCK_NAME = 'ivyforms_legacy_upload_import';

    /** WP-cron event that continues an unfinished move (UploadedFileDirectoryGuard::ensure()). */
    public const CONTINUE_HOOK = 'ivyforms_private_uploads_move';

    /** A request that crashes keeps the lock; the next run takes it over after this. */
    private const LOCK_TIMEOUT_SECONDS = 300;

    private const SECONDS_ON_ADMIN_PAGE = 2;

    private const SECONDS_IN_CRON = 20;

    private const CONTINUE_AFTER_SECONDS = 30;

    /**
     * Runs $batch under the lock and acts on what it returns: MORE schedules the next
     * batch, RETRY sets $retryTransient for an hour (files that could not be moved, entries
     * that could not be read). Does nothing while another request holds the lock.
     *
     * @param callable(callable(): bool): string $batch Gets a callable that says whether
     *                                                   there is time for one more file,
     *                                                   and returns DONE, MORE or RETRY.
     */
    public static function run(string $retryTransient, callable $batch): void
    {
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        if (!WP_Upgrader::create_lock(self::LOCK_NAME, self::LOCK_TIMEOUT_SECONDS)) {
            return;
        }

        $deadline = microtime(true) + (wp_doing_cron() ? self::SECONDS_IN_CRON : self::SECONDS_ON_ADMIN_PAGE);
        try {
            $result = $batch(static function () use ($deadline): bool {
                return microtime(true) < $deadline;
            });
        } finally {
            WP_Upgrader::release_lock(self::LOCK_NAME);
        }

        if ($result === self::RETRY) {
            set_transient($retryTransient, 1, HOUR_IN_SECONDS);
        }

        if ($result === self::MORE && wp_next_scheduled(self::CONTINUE_HOOK) === false) {
            wp_schedule_single_event(time() + self::CONTINUE_AFTER_SECONDS, self::CONTINUE_HOOK);
        }
    }
}
