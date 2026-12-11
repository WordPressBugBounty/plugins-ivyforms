<?php

namespace IvyForms\Services\InstallActions\DB\EntryNote;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Services\InstallActions\DB\AbstractDatabaseTable;

class EntryNotesTable extends AbstractDatabaseTable
{
    public const TABLE = 'entry_notes';

    /**
     * @throws InvalidArgumentException
     */
    public static function buildTable(): string
    {
        $table = self::getTableName();
        // Note content can hold notification names with emoji.
        $charset = self::utf8mb4CharsetClause();

        return "CREATE TABLE $table (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `entryId` INT(11) NOT NULL,
            `type` VARCHAR(50) NOT NULL,
            `content` TEXT NULL,
            `userId` BIGINT(20) UNSIGNED NULL,
            `dateCreated` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `entryId` (`entryId`)
        ) $charset";
    }
}
