<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Features\Features;
use IvyForms\Services\InstallActions\DB\Entry\EntriesTable;
use IvyForms\Services\Translations\BackendStrings;
use WP_Upgrader;

/**
 * Adds what the Akismet spam status needs on the entries table:
 *  - `akismetRequest` TEXT NULL: the comment-check body of a checked entry, replayed when the
 *    entry is later reported as spam or ham. Never holds the API key.
 *  - index `form_status` (formId, status): lists and counts leave spam out on every query.
 *
 * Additive and safe to re-run. Activation hooks do not run when the plugin is updated, so
 * {@see self::maybeRunOnce()} runs it from wp-admin; until it has run, nothing writes the column
 * ({@see self::isCurrent()}).
 */
class AddAkismetRequestToEntries
{
    /** Schema version stored after a successful run; bump SCHEMA_VERSION when run() gains a step. */
    public const OPTION_SCHEMA_VERSION = 'ivyforms_akismet_entries_schema';

    /** Core stores this lock in the `<name>.lock` option. */
    public const LOCK_NAME = 'ivyforms_akismet_entries_schema';

    /** Set after a failed run, so a failing ALTER is retried hourly instead of on every admin request. */
    public const RETRY_TRANSIENT = 'ivyforms_akismet_entries_schema_retry';

    public const COLUMN = 'akismetRequest';
    public const FEATURE_FLAG = 'akismet';
    public const INDEX = 'form_status';

    private const SCHEMA_VERSION = 1;

    public static function maybeRunOnce(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        self::ensureCurrent();
    }

    /**
     * Brings the entries table to the current schema unless it already is, or a failed run is
     * waiting for its hourly retry. Nothing changes while the Akismet release flag is off.
     */
    public static function ensureCurrent(): bool
    {
        if (self::isCurrent()) {
            return true;
        }

        if (!Features::enabled(self::FEATURE_FLAG)) {
            return false;
        }

        if (get_transient(self::RETRY_TRANSIENT) !== false) {
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        // Atomic, so concurrent requests cannot run the ALTERs together.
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

    /**
     * Whether the column exists, so the check body may be written and read.
     */
    public static function isCurrent(): bool
    {
        return (int) get_option(self::OPTION_SCHEMA_VERSION, 0) >= self::SCHEMA_VERSION;
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function run(): bool
    {
        $tableName = EntriesTable::getTableName();

        // Both steps run even when the first fails; the run is done only when both succeed.
        $columnAdded = self::addColumnIfMissing($tableName);
        $indexAdded = self::addIndexIfMissing($tableName);

        return $columnAdded && $indexAdded;
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function rollback(): bool
    {
        global $wpdb;

        $tableName = EntriesTable::getTableName();
        $success = true;

        if (self::indexExists($tableName)) {
            $success = $wpdb->query("ALTER TABLE `{$tableName}` DROP INDEX `" . self::INDEX . '`') !== false;
        }

        if (self::columnExists($tableName)) {
            $dropped = $wpdb->query("ALTER TABLE `{$tableName}` DROP COLUMN `" . self::COLUMN . '`') !== false;
            $success = $success && $dropped;
        }

        if ($success) {
            delete_option(self::OPTION_SCHEMA_VERSION);
        }

        return $success;
    }

    private static function addColumnIfMissing(string $tableName): bool
    {
        global $wpdb;

        if (self::columnExists($tableName)) {
            return true;
        }

        $result = $wpdb->query(
            "ALTER TABLE `{$tableName}` ADD COLUMN `" . self::COLUMN . '` TEXT NULL'
        );

        if ($result === false) {
            error_log(sprintf(
                BackendStrings::getExceptionStrings()['migration_error_add_column'],
                self::COLUMN,
                $tableName
            ));

            return false;
        }

        return true;
    }

    private static function addIndexIfMissing(string $tableName): bool
    {
        global $wpdb;

        if (self::indexExists($tableName)) {
            return true;
        }

        $result = $wpdb->query(
            "ALTER TABLE `{$tableName}` ADD INDEX `" . self::INDEX . '` (`formId`, `status`)'
        );

        if ($result === false) {
            error_log(sprintf(
                BackendStrings::getExceptionStrings()['migration_error_add_column'],
                self::INDEX . ' index',
                $tableName
            ));

            return false;
        }

        return true;
    }

    private static function columnExists(string $tableName): bool
    {
        global $wpdb;

        $column = $wpdb->get_results(
            $wpdb->prepare("SHOW COLUMNS FROM `{$tableName}` LIKE %s", self::COLUMN)
        );

        return !empty($column);
    }

    private static function indexExists(string $tableName): bool
    {
        global $wpdb;

        $index = $wpdb->get_results(
            $wpdb->prepare("SHOW INDEX FROM `{$tableName}` WHERE Key_name = %s", self::INDEX)
        );

        return !empty($index);
    }
}
