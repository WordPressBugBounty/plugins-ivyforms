<?php

/**
 * Slack data hook for deletion
 */

namespace IvyForms\Services\InstallActions;

use IvyForms\Services\InstallActions\DB\Slack\SlackFeedsTable;
use IvyForms\Services\InstallActions\Migrations\EnsureSlackFeedsTable;
use IvyForms\Services\Slack\SlackChannelCache;
use IvyForms\Services\Slack\SlackNotificationDispatcher;

/**
 * Class DeleteSlackDataHook
 *
 * @package IvyForms\Services\InstallActions
 */
class DeleteSlackDataHook
{
    /**
     * Delete the Slack feeds table and the options, transients and queued jobs that go with it.
     */
    public static function delete(): void
    {
        SlackFeedsTable::delete();
        delete_option(EnsureSlackFeedsTable::OPTION_SCHEMA_VERSION);
        delete_option(EnsureSlackFeedsTable::LOCK_NAME . '.lock');
        delete_transient(EnsureSlackFeedsTable::RETRY_TRANSIENT);
        SlackChannelCache::clearAll();
        SlackNotificationDispatcher::deleteAllJobs();
    }
}
