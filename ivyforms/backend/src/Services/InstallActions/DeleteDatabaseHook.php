<?php

/**
 * Database hook for deletion
 */

namespace IvyForms\Services\InstallActions;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Services\InstallActions\DB\Confirmation\ConfirmationsTable;
use IvyForms\Services\InstallActions\DB\Entry\EntriesTable;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Field\FieldsTable;
use IvyForms\Services\InstallActions\DB\Form\FormsTable;
use IvyForms\Services\InstallActions\DB\Notification\NotificationsTable;
use IvyForms\Services\InstallActions\DB\Slack\SlackFeedsTable;
use IvyForms\Services\InstallActions\DB\FieldOptions\FieldOptionsTable;
use IvyForms\Services\InstallActions\DB\Payment\OrdersTable;
use IvyForms\Services\InstallActions\DB\Payment\PaymentsTable;
use IvyForms\Services\InstallActions\Migrations\EnsureSlackFeedsTable;
use IvyForms\Services\InstallActions\Migrations\TrashSchemaMigrations;
use IvyForms\Services\Slack\SlackApiClient;
use IvyForms\Services\Slack\SlackNotificationDispatcher;
use IvyForms\Repository\Multilingual\StringRegistrySnapshotRepository;
use IvyForms\Services\Multilingual\MultilingualUpgradeBootstrap;
use IvyForms\Services\Submission\UploadedFileDirectoryGuard;
use IvyForms\Services\Submission\UploadedFileLegacyImporter;
use IvyForms\Services\Submission\UploadedFileMoveRun;
use IvyForms\Services\Submission\UploadedFilePublicRestore;
use IvyForms\Services\Submission\UploadedFileStorageKey;

/**
 * Class DeleteDatabaseHook
 *
 * @package IvyForms\Services\InstallActions
 */
class DeleteDatabaseHook
{
    /**
     * Delete the plugin tables
     *
     * @throws InvalidArgumentException
     */
    public static function delete(): void
    {
        // Delete in reverse order of creation (respecting foreign keys)
        OrdersTable::delete();
        PaymentsTable::delete();
        FieldOptionsTable::delete();
        EntryFieldsTable::delete();
        EntriesTable::delete();
        ConfirmationsTable::delete();
        NotificationsTable::delete();
        SlackFeedsTable::delete();
        FieldsTable::delete();

        /**
         * Fired after lite tables are dropped, before the forms table.
         * Extensions (e.g. Pro) delete their database tables here.
         *
         * @since 0.1.0
         */
        do_action('ivyforms/delete_database/tables');

        FormsTable::delete();

        delete_option('ivyforms_settings');
        delete_option('ivyforms_version');
        delete_option('ivyforms_access_rules');
        delete_option('ivyforms_access_rules_caps_synced_v2');
        delete_option(MultilingualUpgradeBootstrap::OPTION_FLAG);
        delete_option(MultilingualUpgradeBootstrap::OPTION_CURSOR);
        (new StringRegistrySnapshotRepository())->deleteAll();
        delete_option(EnsureSlackFeedsTable::OPTION_SCHEMA_VERSION);
        delete_option(EnsureSlackFeedsTable::LOCK_NAME . '.lock');
        delete_option(TrashQueryHelper::SCHEMA_READY_OPTION);
        self::deleteFormDeletingMarks();
        // The entries are gone, so nothing refers to this site's private uploads any more.
        // The key stays when the folder could not be deleted: it is what finds it again.
        if (UploadedFileDirectoryGuard::deleteSiteFolder()) {
            delete_option(UploadedFileStorageKey::OPTION);
        }
        delete_option(UploadedFileMoveRun::LOCK_NAME . '.lock');
        delete_transient(UploadedFileLegacyImporter::RETRY_TRANSIENT);
        delete_transient(UploadedFilePublicRestore::RETRY_TRANSIENT);
        wp_clear_scheduled_hook(UploadedFileMoveRun::CONTINUE_HOOK);
        delete_transient(UploadedFileStorageKey::OWNER_WARNING_TRANSIENT);

        delete_transient(SlackApiClient::CHANNELS_TRANSIENT);
        delete_transient(EnsureSlackFeedsTable::RETRY_TRANSIENT);
        delete_transient(TrashSchemaMigrations::RETRY_TRANSIENT);
        SlackNotificationDispatcher::deleteAllJobs();

        /**
         * Fired after lite options are removed.
         * Extensions delete their options, transients, and scheduled events here.
         *
         * @since 0.1.0
         */
        do_action('ivyforms/delete_database/options');
    }

    /**
     * Forms whose permanent delete was left unfinished keep a mark (one option per form).
     */
    private static function deleteFormDeletingMarks(): void
    {
        global $wpdb;

        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like(TrashQueryHelper::DELETING_FORM_OPTION_PREFIX) . '%'
        ));
    }
}
