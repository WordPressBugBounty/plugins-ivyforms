<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\InstallActions\DB\Subscription;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Services\InstallActions\DB\AbstractDatabaseTable;

/**
 * Recurring payments started through a form (IVY-1797). The charges of a subscription are rows
 * of the payments table that point here through `subscriptionId`.
 */
class SubscriptionsTable extends AbstractDatabaseTable
{
    public const TABLE = 'subscriptions';

    /**
     * @return string
     * @throws InvalidArgumentException
     */
    public static function buildTable(): string
    {
        $table = self::getTableName();
        // Plan and customer names can hold emoji. 191 keeps the unique key within 767 bytes in
        // utf8mb4, the index limit of older MySQL; gateway subscription ids are far shorter.
        $charset = self::utf8mb4CharsetClause();

        return "CREATE TABLE $table (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `formId` INT(11) NOT NULL,
                    `entryId` INT(11) NULL,
                    `gateway` VARCHAR(50) NOT NULL,
                    `gatewaySubscriptionId` VARCHAR(191) NOT NULL,
                    `gatewayCustomerId` VARCHAR(255) NULL,
                    `planName` VARCHAR(255) NOT NULL,
                    `billingInterval` VARCHAR(20) NOT NULL,
                    `amount` INT(11) NOT NULL,
                    `currency` VARCHAR(3) NOT NULL,
                    `trialDays` INT(11) NOT NULL DEFAULT 0,
                    `status` VARCHAR(20) NOT NULL,
                    `customerName` VARCHAR(255) NULL,
                    `customerEmail` VARCHAR(255) NULL,
                    `manageUrl` VARCHAR(500) NULL,
                    `nextRenewalAt` DATETIME NULL,
                    `trialEndsAt` DATETIME NULL,
                    `canceledAt` DATETIME NULL,
                    `providerMeta` TEXT NULL,
                    `dateCreated` DATETIME NULL,
                    `dateUpdated` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `gatewaySubscriptionId` (`gatewaySubscriptionId`),
                    KEY `entryId` (`entryId`),
                    KEY `formId` (`formId`),
                    KEY `status` (`status`)
                ) $charset";
    }
}
