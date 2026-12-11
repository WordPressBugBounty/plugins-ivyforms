<?php

/**
 * Plugin install, activation, and uninstall lifecycle hooks.
 *
 * @package IvyForms
 * @since 0.1.0
 */

namespace IvyForms\Plugin;

use Exception;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Features\Features;
use IvyForms\Services\InstallActions\ActivationDatabaseHook;
use IvyForms\Services\InstallActions\ActivationMultisite;
use IvyForms\Services\InstallActions\ActivationNewSiteMultisite;
use IvyForms\Services\InstallActions\ActivationCapabilitiesHook;
use IvyForms\Services\InstallActions\ActivationSettingsHook;
use IvyForms\Services\InstallActions\DeleteDatabaseHook;
use IvyForms\Services\InstallActions\DeletionMultisite;
use IvyForms\Services\Entry\DraftEntryService;
use IvyForms\Services\Entry\EntryRetentionService;
use IvyForms\Services\InstallActions\Migrations\AddPartialEntryColumnsToEntries;
use IvyForms\Services\InstallActions\Migrations\AddAkismetRequestToEntries;
use IvyForms\Services\InstallActions\Migrations\EnsureEntryNotesTable;
use IvyForms\Services\InstallActions\Migrations\EnsureSlackFeedsTable;
use IvyForms\Services\InstallActions\Migrations\EnsureSubscriptionSchema;
use IvyForms\Services\InstallActions\Migrations\TrashSchemaMigrations;
use IvyForms\Services\Permissions\AccessRulesCapabilityBootstrap;
use IvyForms\Services\Submission\UploadedFileDirectoryGuard;
use IvyForms\Services\Submission\UploadedFileMoveRun;

/**
 * Handles WordPress activation / deactivation / uninstall callbacks.
 */
class PluginInstallLifecycle
{
    /**
     * @param bool $networkWide
     * @throws InvalidArgumentException
     */
    public static function activation(bool $networkWide): void
    {
        //Network activation
        if ($networkWide && function_exists('is_multisite') && is_multisite()) {
            ActivationMultisite::init();
        }

        ActivationDatabaseHook::init();
        ActivationCapabilitiesHook::ensureAdministratorCaps();
        UploadedFileDirectoryGuard::ensure();
    }

    /**
     * Ensures IvyForms capabilities exist on the Administrator role after upgrades,
     * and runs one-time schema upgrades that cannot wait for a reactivation.
     */
    public static function maybeEnsureAdministratorCapabilities(): void
    {
        if (!is_admin()) {
            return;
        }
        ActivationCapabilitiesHook::ensureAdministratorCapsIfMissing();
        AccessRulesCapabilityBootstrap::maybeRunOnce();
        EnsureSlackFeedsTable::maybeRunOnce();
        if (Features::enabled('resend-notification')) {
            EnsureEntryNotesTable::maybeRunOnce();
        }
        AddPartialEntryColumnsToEntries::maybeRunOnce();
        if (Features::enabled('subscription-payments')) {
            EnsureSubscriptionSchema::maybeRunOnce();
        }
        AddAkismetRequestToEntries::maybeRunOnce();
    }

    /**
     * Runs the Trash schema migration on a site updated without reactivation (admin requests only).
     */
    public static function maybeMigrateTrashSchema(): void
    {
        TrashSchemaMigrations::maybeRun();
    }

    /**
     * @param int $siteId
     * @throws InvalidArgumentException
     */
    public static function initNewSite(int $siteId): void
    {
        ActivationNewSiteMultisite::init($siteId);
    }

    /**
     * @throws Exception
     */
    public static function activationSettings(): void
    {
        ActivationSettingsHook::init();
    }

    /**
     * Runs the activation routines for the current site after a version change,
     * without deactivating and reactivating the plugin. Toggling activation would
     * drop network-wide activation on multisite and deactivate IvyForms Pro.
     *
     * @throws Exception
     */
    public static function runUpgradeRoutines(): void
    {
        self::activation(false);
        self::activationSettings();
    }

    /**
     * Plugin deactivation: intentionally does not delete data (see {@see self::deletion()}); only
     * stops the expired-draft cleanup schedule, the automatic deletion of old entries and an
     * unfinished move of uploaded files (it continues from where it stopped on the next admin page).
     */
    public static function deactivation(): void
    {
        wp_clear_scheduled_hook(DraftEntryService::CLEANUP_HOOK);
        wp_clear_scheduled_hook(EntryRetentionService::CLEANUP_HOOK);
        wp_clear_scheduled_hook(EntryRetentionService::CONTINUE_HOOK);
        wp_clear_scheduled_hook(UploadedFileMoveRun::CONTINUE_HOOK);
    }

    /**
     * Uninstall function when plugin is deleted
     * @throws InvalidArgumentException
     */
    public static function deletion(): void
    {
        //Network deletion: every site, including this one, decides for itself
        if (
            function_exists('is_multisite') &&
            is_multisite()
        ) {
            DeletionMultisite::delete();
            return;
        }

        DeleteDatabaseHook::deleteIfEnabled();
    }
}
