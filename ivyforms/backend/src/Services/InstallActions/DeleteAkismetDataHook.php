<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\InstallActions;

use IvyForms\Services\InstallActions\Migrations\AddAkismetRequestToEntries;
use IvyForms\Services\Security\Akismet\AkismetSettingsStore;

/**
 * Class DeleteAkismetDataHook
 *
 * @package IvyForms\Services\InstallActions
 */
class DeleteAkismetDataHook
{
    /**
     * Delete the options and the transient Akismet keeps outside the settings: the schema marks of
     * its entries column and the count of rejected spam. The key goes with the settings, the
     * column with the entries table.
     */
    public static function delete(): void
    {
        delete_option(AddAkismetRequestToEntries::OPTION_SCHEMA_VERSION);
        delete_option(AddAkismetRequestToEntries::LOCK_NAME . '.lock');
        delete_transient(AddAkismetRequestToEntries::RETRY_TRANSIENT);
        delete_option(AkismetSettingsStore::REJECT_COUNTS_OPTION);
    }
}
