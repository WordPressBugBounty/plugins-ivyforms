<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Services\InstallActions\DB\Entry\EntriesTable;
use IvyForms\Services\Translations\BackendStrings;
use WP_Upgrader;

/**
 * Migration: add the Save & Continue (partial entry / draft) foundation columns
 * to the entries table.
 *
 * Adds:
 *  - `lifecycleStatus` VARCHAR(20) NOT NULL DEFAULT 'submitted'
 *  - `expiresAt` DATETIME NULL
 *  - `expiryWarningAt` DATETIME NULL — when the draft starts counting as expiring soon, set on
 *    every save so the "expiring soon" filter compares two columns instead of computing a window
 *  - `resumeTokenHash` CHAR(64) NULL (unique) — SHA-256 hex digest of the raw
 *    resume token; the raw token itself is never stored.
 *  - `draftMeta` LONGTEXT NULL
 *
 * Plus a unique index on `resumeTokenHash`, a composite index on `(formId, userId, lifecycleStatus)`
 * for draft lookups, and one on `(lifecycleStatus, expiresAt)` for the expired-draft purge.
 *
 * Upgrade path: earlier releases stored the resume token in plaintext in a
 * `resumeToken` column. When that legacy column is detected, this migration
 * backfills `resumeTokenHash` with `SHA2(resumeToken, 256)`, drops the legacy
 * unique index/column, and continues as normal. Fresh installs never see the
 * legacy column and simply get `resumeTokenHash` added directly.
 *
 * Also backfills `lifecycleStatus` on existing rows that predate the column
 * default (e.g. rows inserted between the column being added and this
 * migration completing on a previous, interrupted run).
 *
 * Safe to re-run: each column/index is checked for existence before being
 * added, and the legacy migration/backfill steps are no-ops once complete.
 *
 * Activation hooks do not run when the plugin is updated, so {@see self::maybeRunOnce()} runs it
 * from wp-admin and draft writes call {@see self::ensureCurrent()}. Until it has run, Lite does not
 * read or write these columns ({@see self::isCurrent()}).
 *
 * @package IvyForms\Services\InstallActions\Migrations
 */
class AddPartialEntryColumnsToEntries
{
    /** Schema version stored after a successful run; bump SCHEMA_VERSION when run() gains a step. */
    public const OPTION_SCHEMA_VERSION = 'ivyforms_partial_entry_schema';

    /** Core stores this lock in the `<name>.lock` option. */
    public const LOCK_NAME = 'ivyforms_partial_entry_schema';

    /** Set after a failed run, so a failing ALTER is retried hourly instead of on every request. */
    public const RETRY_TRANSIENT = 'ivyforms_partial_entry_schema_retry';

    private const SCHEMA_VERSION = 1;

    private const LEGACY_TOKEN_COLUMN = 'resumeToken';
    private const TOKEN_HASH_COLUMN = 'resumeTokenHash';

    private const COLUMNS = [
        'lifecycleStatus'       => "VARCHAR(20) NOT NULL DEFAULT 'submitted' AFTER `starred`",
        'expiresAt'             => 'DATETIME NULL AFTER `lifecycleStatus`',
        'expiryWarningAt'       => 'DATETIME NULL AFTER `expiresAt`',
        self::TOKEN_HASH_COLUMN => 'CHAR(64) NULL AFTER `expiryWarningAt`',
        'draftMeta'             => 'LONGTEXT NULL AFTER `' . self::TOKEN_HASH_COLUMN . '`',
    ];

    public static function maybeRunOnce(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        self::ensureCurrent();
    }

    /**
     * Brings the entries table to the current schema unless it already is, or a failed run is
     * waiting for its hourly retry.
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
     * Whether the draft columns exist, so queries and inserts may use them.
     */
    public static function isCurrent(): bool
    {
        return (int) get_option(self::OPTION_SCHEMA_VERSION, 0) >= self::SCHEMA_VERSION;
    }

    /**
     * Run the migration.
     *
     * @return bool True if successful, false otherwise
     * @throws InvalidArgumentException
     */
    public static function run(): bool
    {
        $success = true;

        foreach (self::COLUMNS as $column => $definition) {
            if (!self::addColumnIfMissing($column, $definition)) {
                $success = false;
            }
        }

        if (!self::migrateLegacyResumeTokenColumn()) {
            $success = false;
        }

        if (
            !self::addIndexIfMissing(
                self::TOKEN_HASH_COLUMN,
                'ADD UNIQUE INDEX `' . self::TOKEN_HASH_COLUMN . '` (`' . self::TOKEN_HASH_COLUMN . '`)'
            )
        ) {
            $success = false;
        }

        if (
            !self::addIndexIfMissing(
                'formId_userId_lifecycleStatus',
                'ADD INDEX `formId_userId_lifecycleStatus` (`formId`, `userId`, `lifecycleStatus`)'
            )
        ) {
            $success = false;
        }

        if (
            !self::addIndexIfMissing(
                'lifecycleStatus_expiresAt',
                'ADD INDEX `lifecycleStatus_expiresAt` (`lifecycleStatus`, `expiresAt`)'
            )
        ) {
            $success = false;
        }

        if (!self::backfillLifecycleStatus() || !self::backfillExpiryWarningAt()) {
            $success = false;
        }

        return $success;
    }

    /**
     * Migrate rows away from the legacy plaintext `resumeToken` column, if present.
     *
     * Hashes any legacy plaintext tokens into `resumeTokenHash`, then drops the
     * legacy unique index and column. No-op once the legacy column is gone.
     *
     * @return bool True if successful, false otherwise
     * @throws InvalidArgumentException
     */
    private static function migrateLegacyResumeTokenColumn(): bool
    {
        global $wpdb;

        if (!self::columnExists(self::LEGACY_TOKEN_COLUMN)) {
            return true;
        }

        $success = true;
        $tableName = EntriesTable::getTableName();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query(
            "UPDATE `{$tableName}`
                SET `" . self::TOKEN_HASH_COLUMN . "` = SHA2(`" . self::LEGACY_TOKEN_COLUMN . "`, 256)
                WHERE `" . self::LEGACY_TOKEN_COLUMN . "` IS NOT NULL
                AND `" . self::LEGACY_TOKEN_COLUMN . "` != ''
                AND (`" . self::TOKEN_HASH_COLUMN . "` IS NULL OR `" . self::TOKEN_HASH_COLUMN . "` = '')"
        );

        if ($result === false) {
            error_log(sprintf(
                BackendStrings::getExceptionStrings()['migration_error_add_column'],
                self::TOKEN_HASH_COLUMN,
                $tableName
            ));

            // Keep the legacy column: dropping it now would lose every plaintext token for good.
            return false;
        }

        if (self::indexExists(self::LEGACY_TOKEN_COLUMN)) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
            $dropIndexResult = $wpdb->query(
                "ALTER TABLE `{$tableName}` DROP INDEX `" . self::LEGACY_TOKEN_COLUMN . '`'
            );

            if ($dropIndexResult === false) {
                error_log(sprintf(
                    BackendStrings::getExceptionStrings()['migration_error_add_column'],
                    self::LEGACY_TOKEN_COLUMN,
                    $tableName
                ));
                $success = false;
            }
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
        $dropColumnResult = $wpdb->query(
            "ALTER TABLE `{$tableName}` DROP COLUMN `" . self::LEGACY_TOKEN_COLUMN . '`'
        );

        if ($dropColumnResult === false) {
            error_log(sprintf(
                BackendStrings::getExceptionStrings()['migration_error_add_column'],
                self::LEGACY_TOKEN_COLUMN,
                $tableName
            ));
            $success = false;
        }

        return $success;
    }

    /**
     * Backfill `lifecycleStatus` on rows that predate the column default.
     *
     * @return bool True if successful, false otherwise
     * @throws InvalidArgumentException
     */
    private static function backfillLifecycleStatus(): bool
    {
        global $wpdb;

        $tableName = EntriesTable::getTableName();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query(
            "UPDATE `{$tableName}`
                SET `lifecycleStatus` = 'submitted'
                WHERE `lifecycleStatus` IS NULL OR `lifecycleStatus` = ''"
        );

        if ($result === false) {
            error_log(sprintf(
                BackendStrings::getExceptionStrings()['migration_error_add_column'],
                'lifecycleStatus',
                $tableName
            ));
            return false;
        }

        return true;
    }

    /**
     * Set `expiryWarningAt` on drafts saved before the column existed: the final ~10% of the
     * window from the last save to `expiresAt`, at least one day.
     *
     * @return bool True if successful, false otherwise
     * @throws InvalidArgumentException
     */
    private static function backfillExpiryWarningAt(): bool
    {
        global $wpdb;

        $tableName = EntriesTable::getTableName();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query(
            "UPDATE `{$tableName}`
                SET `expiryWarningAt` = DATE_SUB(`expiresAt`, INTERVAL GREATEST(1, ROUND(
                    TIMESTAMPDIFF(SECOND, COALESCE(`dateEdited`, `dateCreated`), `expiresAt`) / 86400 * 0.1
                )) DAY)
                WHERE `lifecycleStatus` = 'draft' AND `expiresAt` IS NOT NULL AND `expiryWarningAt` IS NULL"
        );

        if ($result === false) {
            error_log(sprintf(
                BackendStrings::getExceptionStrings()['migration_error_add_column'],
                'expiryWarningAt',
                $tableName
            ));
            return false;
        }

        return true;
    }

    /**
     * Check whether a column exists on the entries table.
     *
     * @throws InvalidArgumentException
     */
    private static function columnExists(string $column): bool
    {
        global $wpdb;

        $tableName = EntriesTable::getTableName();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $columnExists = $wpdb->get_results(
            "SHOW COLUMNS FROM `{$tableName}` LIKE '{$column}'"
        );

        return !empty($columnExists);
    }

    /**
     * Check whether an index exists on the entries table.
     *
     * @throws InvalidArgumentException
     */
    private static function indexExists(string $indexName): bool
    {
        global $wpdb;

        $tableName = EntriesTable::getTableName();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $indexExists = $wpdb->get_results(
            "SHOW INDEX FROM `{$tableName}` WHERE Key_name = '{$indexName}'"
        );

        return !empty($indexExists);
    }

    /**
     * Add a single column if it does not yet exist.
     *
     * @throws InvalidArgumentException
     */
    private static function addColumnIfMissing(string $column, string $definition): bool
    {
        global $wpdb;

        $tableName = EntriesTable::getTableName();

        if (self::columnExists($column)) {
            return true;
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query(
            "ALTER TABLE `{$tableName}` ADD COLUMN `{$column}` {$definition}"
        );

        if ($result === false) {
            error_log(sprintf(
                BackendStrings::getExceptionStrings()['migration_error_add_column'],
                $column,
                $tableName
            ));
            return false;
        }

        return true;
    }

    /**
     * Add a single index if it does not yet exist.
     *
     * @throws InvalidArgumentException
     */
    private static function addIndexIfMissing(string $indexName, string $alterClause): bool
    {
        global $wpdb;

        $tableName = EntriesTable::getTableName();

        if (self::indexExists($indexName)) {
            return true;
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query("ALTER TABLE `{$tableName}` {$alterClause}");

        if ($result === false) {
            error_log(sprintf(
                BackendStrings::getExceptionStrings()['migration_error_add_column'],
                $indexName,
                $tableName
            ));
            return false;
        }

        return true;
    }

    /**
     * Rollback migration (for development purposes)
     *
     * @return bool
     * @throws InvalidArgumentException
     */
    public static function rollback(): bool
    {
        global $wpdb;

        $tableName = EntriesTable::getTableName();

        foreach (array_keys(self::COLUMNS) as $column) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->query("ALTER TABLE `{$tableName}` DROP COLUMN `{$column}`");
        }

        return true;
    }
}
