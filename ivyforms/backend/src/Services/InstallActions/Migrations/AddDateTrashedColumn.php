<?php

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Services\Translations\BackendStrings;

/**
 * Shared body for the migrations that add a nullable, indexed `dateTrashed` column (forms, entries).
 * Each concrete migration names its own table so a failure in one never blocks the other.
 *
 * No rollback on purpose: dropping the column would erase every trash timestamp.
 */
abstract class AddDateTrashedColumn
{
    private const COLUMN = 'dateTrashed';

    /**
     * Lists filter on `dateTrashed` and the Trash view and Empty Trash select by it.
     */
    private const INDEX = 'dateTrashed';

    /**
     * @param string $tableName Fully prefixed table name
     * @return bool
     */
    protected static function addColumnTo(string $tableName): bool
    {
        global $wpdb;

        $columnExists = self::columnExists($wpdb, $tableName);

        if ($columnExists === null) {
            self::logFailure($tableName);

            return false;
        }

        if ($columnExists) {
            return true;
        }

        // No AFTER: a positioned column makes older MySQL/MariaDB copy the whole table,
        // while an appended one is added instantly. Queries name their columns.
        $result = $wpdb->query(
            "ALTER TABLE `{$tableName}` ADD COLUMN `" . self::COLUMN . "` DATETIME NULL"
        );

        if ($result === false) {
            self::logFailure($tableName);

            return false;
        }

        return true;
    }

    /**
     * @param string $tableName Fully prefixed table name
     * @return bool
     */
    protected static function addIndexTo(string $tableName): bool
    {
        global $wpdb;

        $indexes = $wpdb->get_results(
            $wpdb->prepare("SHOW INDEX FROM `{$tableName}` WHERE Key_name = %s", self::INDEX)
        );

        if ($indexes === null) {
            self::logIndexFailure($tableName);

            return false;
        }

        if (!empty($indexes)) {
            return true;
        }

        $result = $wpdb->query(
            "ALTER TABLE `{$tableName}` ADD INDEX `" . self::INDEX . "` (`" . self::COLUMN . "`)"
        );

        if ($result === false) {
            self::logIndexFailure($tableName);

            return false;
        }

        return true;
    }

    private static function logIndexFailure(string $tableName): void
    {
        error_log(sprintf(
            BackendStrings::getExceptionStrings()['migration_error_add_index'],
            self::INDEX,
            $tableName
        ));
    }

    private static function logFailure(string $tableName): void
    {
        error_log(sprintf(
            BackendStrings::getExceptionStrings()['migration_error_add_column'],
            self::COLUMN,
            $tableName
        ));
    }

    /**
     * @param \wpdb $wpdb
     * @return bool|null True when present, false when absent, null when lookup failed
     */
    private static function columnExists($wpdb, string $tableName): ?bool
    {
        $results = $wpdb->get_results(
            "SHOW COLUMNS FROM `{$tableName}` LIKE '" . self::COLUMN . "'"
        );

        if ($results === null) {
            return null;
        }

        return !empty($results);
    }
}
