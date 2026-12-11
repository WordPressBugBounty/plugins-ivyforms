<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Services\InstallActions\DB\Payment\PaymentsTable;
use IvyForms\Services\InstallActions\DB\Subscription\SubscriptionsTable;
use WP_Upgrader;

/**
 * The subscriptions table and the payments columns that tie a charge to a subscription (IVY-1797).
 *
 * Activation runs it, but an update does not, so admin requests and the first subscription write
 * make sure it is in place too. A failed run waits an hour before the next try.
 */
class EnsureSubscriptionSchema
{
    /** Schema version stored after a successful run; bump SCHEMA_VERSION when run() gains a step. */
    public const OPTION_SCHEMA_VERSION = 'ivyforms_subscription_schema';

    /** Core stores this lock in the `<name>.lock` option. */
    public const LOCK_NAME = 'ivyforms_subscription_schema';

    public const RETRY_TRANSIENT = 'ivyforms_subscription_schema_retry';

    private const SCHEMA_VERSION = 1;

    /** Payment columns added by this migration, with their definitions. */
    private const PAYMENT_COLUMNS = [
        'type'           => "VARCHAR(20) NOT NULL DEFAULT 'one_time' AFTER `status`",
        'subscriptionId' => 'INT(11) NULL AFTER `type`',
    ];

    public static function maybeRunOnce(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        self::ensureCurrent();
    }

    public static function ensureCurrent(): bool
    {
        if (self::isCurrent()) {
            return true;
        }

        if (get_transient(self::RETRY_TRANSIENT) !== false) {
            return false;
        }

        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        // Atomic, so concurrent requests cannot alter the tables together.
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
     * @throws InvalidArgumentException
     */
    public static function run(): bool
    {
        global $wpdb;

        $subscriptionsTable = SubscriptionsTable::getTableName();
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $subscriptionsTable)) !== $subscriptionsTable) {
            SubscriptionsTable::init();
            // dbDelta does not report a failed CREATE, so check the table is there.
            if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $subscriptionsTable)) !== $subscriptionsTable) {
                return false;
            }
        }

        $paymentsTable = PaymentsTable::getTableName();
        foreach (self::PAYMENT_COLUMNS as $column => $definition) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
            if (!empty($wpdb->get_results("SHOW COLUMNS FROM `{$paymentsTable}` LIKE '{$column}'"))) {
                continue;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
            if ($wpdb->query("ALTER TABLE `{$paymentsTable}` ADD COLUMN `{$column}` {$definition}") === false) {
                return false;
            }
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        if (empty($wpdb->get_results("SHOW INDEX FROM `{$paymentsTable}` WHERE Key_name = 'subscriptionId'"))) {
            // A failed index is retried later; the columns above are already in place by then.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
            if ($wpdb->query("ALTER TABLE `{$paymentsTable}` ADD KEY `subscriptionId` (`subscriptionId`)") === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Plugin uninstall: the payments table is dropped on its own, so only the subscriptions
     * table and the schema state go here.
     *
     * @throws InvalidArgumentException
     */
    public static function uninstall(): void
    {
        SubscriptionsTable::delete();
        delete_option(self::OPTION_SCHEMA_VERSION);
        delete_option(self::LOCK_NAME . '.lock');
        delete_transient(self::RETRY_TRANSIENT);
    }
}
