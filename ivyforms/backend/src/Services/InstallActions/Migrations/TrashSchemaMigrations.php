<?php

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Common\Helpers\TrashQueryHelper;

/**
 * Adds `dateTrashed` and its index to forms and entries, then records that the Trash schema is ready.
 *
 * Like its sibling migrations it logs and returns false instead of throwing. Nothing reads or writes
 * the column until {@see TrashQueryHelper::isSchemaReady()} is true: until then every row reads as
 * active and trash writes are refused, so a failed step leaves the plugin working without Trash.
 */
class TrashSchemaMigrations
{
    /**
     * Set after a failed attempt, so a site whose ALTER keeps failing retries hourly
     * instead of on every admin request.
     */
    public const RETRY_TRANSIENT = 'ivyforms_trash_schema_retry';

    /**
     * @return bool True when both tables have the column and the index
     */
    public static function run(): bool
    {
        // Both run even when the first fails, so one table never blocks the other.
        $formsReady   = AddDateTrashedToForms::run();
        $entriesReady = AddDateTrashedToEntries::run();

        if (!$formsReady || !$entriesReady) {
            return false;
        }

        update_option(TrashQueryHelper::SCHEMA_READY_OPTION, 1, true);

        return true;
    }

    /**
     * Plugin updates do not fire the activation hook, so a site updated in place gets the
     * schema from the next admin page an administrator opens. Never from AJAX (admin-ajax.php
     * also serves anonymous visitors). `manage_options`, like EnsureSlackFeedsTable, so a
     * multisite subsite admin (no `activate_plugins`) migrates their own site too.
     */
    public static function maybeRun(): void
    {
        if (
            !is_admin()
            || wp_doing_ajax()
            || TrashQueryHelper::isSchemaReady()
            || !current_user_can('manage_options')
            || get_transient(self::RETRY_TRANSIENT)
        ) {
            return;
        }

        if (!self::run()) {
            set_transient(self::RETRY_TRANSIENT, 1, HOUR_IN_SECONDS);
        }
    }
}
