<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\InstallActions\DB\Entry;

use IvyForms\Services\InstallActions\DB\AbstractDatabaseTable;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Features\Features;
use IvyForms\Services\InstallActions\Migrations\AddAkismetRequestToEntries;

/**
 * Class EntriesTable
 *
 * @package IvyForms\Services\InstallActions\DB\Form
 */
class EntriesTable extends AbstractDatabaseTable
{
    public const TABLE = 'entries';

    /**
     * @return string
     * @throws InvalidArgumentException
     */
    public static function buildTable(): string
    {
        $table = self::getTableName();

        // What the Akismet spam status needs (IVY-1638), only while its release flag is on. A table
        // created before that gets both from AddAkismetRequestToEntries once the flag is on.
        $akismetColumn = '';
        $akismetIndex = '';
        if (Features::enabled(AddAkismetRequestToEntries::FEATURE_FLAG)) {
            $indent = "\n                    ";
            $akismetColumn = $indent . '`' . AddAkismetRequestToEntries::COLUMN . '` TEXT NULL,';
            $akismetIndex = ',' . $indent . 'KEY `' . AddAkismetRequestToEntries::INDEX . '` (`formId`, `status`)';
        }

        return "CREATE TABLE $table (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `formId` INT(11) NOT NULL,
                    `dateCreated` DATETIME NULL,
                    `dateEdited` DATETIME NULL,
                    `dateTrashed` DATETIME NULL,
                    `status` VARCHAR(20) NULL DEFAULT 'unread',
                    `userId` INT(11) NULL,
                    `ipAddress` VARCHAR(255) NULL,
                    `userAgent` VARCHAR(255) NULL,
                    `sourceURL` VARCHAR(255) NULL,
                    `starred` INT(11) NULL,
                    `lifecycleStatus` VARCHAR(20) NOT NULL DEFAULT 'submitted',
                    `expiresAt` DATETIME NULL,
                    `expiryWarningAt` DATETIME NULL,
                    `resumeTokenHash` CHAR(64) NULL,
                    `draftMeta` LONGTEXT NULL,{$akismetColumn}
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `resumeTokenHash` (`resumeTokenHash`),
                    KEY `formId_userId_lifecycleStatus` (`formId`,`userId`,`lifecycleStatus`),
                    KEY `lifecycleStatus_expiresAt` (`lifecycleStatus`,`expiresAt`){$akismetIndex}
                ) DEFAULT CHARSET=utf8 COLLATE utf8_general_ci";
    }
}
