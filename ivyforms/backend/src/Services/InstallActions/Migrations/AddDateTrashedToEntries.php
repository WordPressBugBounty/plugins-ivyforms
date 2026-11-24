<?php

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Services\InstallActions\DB\Entry\EntriesTable;

/**
 * Adds the nullable `dateTrashed` column that marks an entry as sitting in Trash, and its index.
 */
class AddDateTrashedToEntries extends AddDateTrashedColumn
{
    /**
     * Run the migration
     *
     * @return bool
     */
    public static function run(): bool
    {
        $tableName = EntriesTable::getTableName();

        // The index needs the column, so it is only attempted once the column exists.
        return self::addColumnTo($tableName) && self::addIndexTo($tableName);
    }
}
