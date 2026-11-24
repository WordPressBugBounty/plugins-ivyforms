<?php

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Services\InstallActions\DB\Form\FormsTable;

/**
 * Adds the nullable `dateTrashed` column that marks a form as sitting in Trash, and its index.
 */
class AddDateTrashedToForms extends AddDateTrashedColumn
{
    /**
     * Run the migration
     *
     * @return bool
     */
    public static function run(): bool
    {
        $tableName = FormsTable::getTableName();

        // The index needs the column, so it is only attempted once the column exists.
        return self::addColumnTo($tableName) && self::addIndexTo($tableName);
    }
}
