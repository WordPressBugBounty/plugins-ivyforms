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
use IvyForms\Services\InstallActions\ActivationDatabaseHook;
use IvyForms\Services\InstallActions\ActivationMultisite;
use IvyForms\Services\InstallActions\ActivationNewSiteMultisite;
use IvyForms\Services\InstallActions\ActivationCapabilitiesHook;
use IvyForms\Services\InstallActions\ActivationSettingsHook;
use IvyForms\Services\InstallActions\DeleteDatabaseHook;
use IvyForms\Services\InstallActions\DeletionMultisite;
use IvyForms\Services\Entry\DraftEntryService;
use IvyForms\Services\InstallActions\Migrations\AddPartialEntryColumnsToEntries;
use IvyForms\Services\InstallActions\Migrations\EnsureSlackFeedsTable;
use IvyForms\Services\InstallActions\Migrations\TrashSchemaMigrations;
use IvyForms\Services\Permissions\AccessRulesCapabilityBootstrap;
use IvyForms\Services\Settings\SettingsService;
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
        AddPartialEntryColumnsToEntries::maybeRunOnce();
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
     * Plugin deactivation: intentionally does not delete data (see {@see self::deletion()}); only
     * stops the expired-draft cleanup schedule and an unfinished move of uploaded files (it
     * continues from where it stopped on the next admin page).
     */
    public static function deactivation(): void
    {
        wp_clear_scheduled_hook(DraftEntryService::CLEANUP_HOOK);
        wp_clear_scheduled_hook(UploadedFileMoveRun::CONTINUE_HOOK);
    }

    /**
     * Uninstall function when plugin is deleted
     * @throws InvalidArgumentException
     */
    public static function deletion(): void
    {
        $settingsService = new SettingsService();

        if ($settingsService->getSetting('general', 'delete_on_uninstall')) {
            //Network deletion
            if (
                function_exists('is_multisite') &&
                is_multisite()
            ) {
                DeletionMultisite::delete();
            }

            DeleteDatabaseHook::delete();
        }
    }
}
