<?php

/**
 * Database hook for deletion
 */

namespace IvyForms\Services\InstallActions;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Services\Ai\AiUsageService;
use IvyForms\Services\Entry\EntryRetentionService;
use IvyForms\Services\InstallActions\DB\Confirmation\ConfirmationsTable;
use IvyForms\Services\InstallActions\DB\Entry\EntriesTable;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Field\FieldsTable;
use IvyForms\Services\InstallActions\DB\Form\FormsTable;
use IvyForms\Services\InstallActions\DB\Notification\NotificationsTable;
use IvyForms\Services\InstallActions\DB\FieldOptions\FieldOptionsTable;
use IvyForms\Services\InstallActions\DB\GoogleSheets\GoogleSheetsTable;
use IvyForms\Services\InstallActions\DB\Payment\OrdersTable;
use IvyForms\Services\InstallActions\DB\Payment\PaymentsTable;
use IvyForms\Services\Settings\SettingsService;
use IvyForms\Services\InstallActions\Migrations\EnsureEntryNotesTable;
use IvyForms\Services\InstallActions\Migrations\EnsureSubscriptionSchema;
use IvyForms\Services\InstallActions\Migrations\TrashSchemaMigrations;
use IvyForms\Repository\Multilingual\StringRegistrySnapshotRepository;
use IvyForms\Services\Multilingual\MultilingualUpgradeBootstrap;

/**
 * Class DeleteDatabaseHook
 *
 * @package IvyForms\Services\InstallActions
 */
class DeleteDatabaseHook
{
    /**
     * Delete the plugin data for the current site only when that site's own
     * "delete on uninstall" setting is enabled.
     *
     * @throws InvalidArgumentException
     */
    public static function deleteIfEnabled(): void
    {
        $settingsService = new SettingsService();
        if (!$settingsService->getSetting('general', 'delete_on_uninstall')) {
            return;
        }

        self::delete();
    }

    /**
     * Delete the plugin tables
     *
     * @throws InvalidArgumentException
     */
    public static function delete(): void
    {
        // Delete in reverse order of creation (respecting foreign keys)
        EnsureSubscriptionSchema::uninstall();
        OrdersTable::delete();
        PaymentsTable::delete();
        // Integrations are keyed by form ID; a reinstall can reuse those IDs for new forms
        GoogleSheetsTable::delete();
        FieldOptionsTable::delete();
        EntryFieldsTable::delete();
        EnsureEntryNotesTable::uninstall();
        EntriesTable::delete();
        ConfirmationsTable::delete();
        NotificationsTable::delete();
        DeleteSlackDataHook::delete();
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
        delete_option('ivyforms_partial_lifecycle_statuses');
        DeleteAccessRulesHook::delete();
        delete_option('ivyforms_row_index_seed_completed');
        delete_option(MultilingualUpgradeBootstrap::OPTION_FLAG);
        delete_option(MultilingualUpgradeBootstrap::OPTION_CURSOR);
        (new StringRegistrySnapshotRepository())->deleteAll();
        delete_option(TrashQueryHelper::SCHEMA_READY_OPTION);
        delete_option(AiUsageService::OPTION);
        DeleteAkismetDataHook::delete();
        self::deleteFormDeletingMarks();
        DeleteUploadedFilesHook::delete();
        wp_clear_scheduled_hook(EntryRetentionService::CLEANUP_HOOK);
        wp_clear_scheduled_hook(EntryRetentionService::CONTINUE_HOOK);
        delete_option(EntryRetentionService::SKIPPED_OPTION);
        delete_option(EntryRetentionService::FAILED_FORMS_OPTION);
        delete_option(EntryRetentionService::RUN_FAILED_OPTION);

        delete_transient(TrashSchemaMigrations::RETRY_TRANSIENT);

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
