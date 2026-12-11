<?php

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Services\InstallActions\DB\EntryNote\EntryNotesTable;
use WP_Upgrader;

class EnsureEntryNotesTable
{
    /** Schema version stored after a successful run; bump SCHEMA_VERSION when run() gains a step. */
    public const OPTION_SCHEMA_VERSION = 'ivyforms_entry_notes_schema';

    /** Core stores this lock in the `<name>.lock` option. */
    public const LOCK_NAME = 'ivyforms_entry_notes_schema';

    /** Set after a failed run, so a failing CREATE is retried hourly instead of on every admin request. */
    public const RETRY_TRANSIENT = 'ivyforms_entry_notes_schema_retry';

    private const SCHEMA_VERSION = 1;

    /**
     * Activation hooks do not run when the plugin is updated, so an updated
     * site would have no entry_notes table.
     */
    public static function maybeRunOnce(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        self::ensureCurrent();
    }

    /**
     * Creates the table unless it already exists, or a failed run is waiting for
     * its hourly retry. Adding a note calls this too, so it does not depend on an
     * admin having opened wp-admin since the update.
     */
    public static function ensureCurrent(): bool
    {
        if (self::isCurrent()) {
            return true;
        }

        if (get_transient(self::RETRY_TRANSIENT) !== false) {
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        // Atomic, so concurrent requests cannot run the CREATE together.
        if (!WP_Upgrader::create_lock(self::LOCK_NAME)) {
            return false;
        }

        try {
            $upToDate = self::run();
        } catch (InvalidArgumentException $exception) {
            $upToDate = false;
        } finally {
            WP_Upgrader::release_lock(self::LOCK_NAME);
        }

        if (!$upToDate) {
            set_transient(self::RETRY_TRANSIENT, 1, HOUR_IN_SECONDS);

            return false;
        }

        // Autoloaded so the check costs no query.
        update_option(self::OPTION_SCHEMA_VERSION, self::SCHEMA_VERSION, true);

        return true;
    }

    public static function isCurrent(): bool
    {
        return (int) get_option(self::OPTION_SCHEMA_VERSION, 0) >= self::SCHEMA_VERSION;
    }

    /**
     * Plugin uninstall: drop the table and forget its schema state.
     *
     * @throws InvalidArgumentException
     */
    public static function uninstall(): void
    {
        EntryNotesTable::delete();
        delete_option(self::OPTION_SCHEMA_VERSION);
        delete_option(self::LOCK_NAME . '.lock');
        delete_transient(self::RETRY_TRANSIENT);
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function run(): bool
    {
        global $wpdb;

        $tableName = EntryNotesTable::getTableName();
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $tableName)) === $tableName) {
            return true;
        }

        EntryNotesTable::init();

        // dbDelta does not report a failed CREATE, so check the table is there.
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $tableName)) === $tableName;
    }
}
