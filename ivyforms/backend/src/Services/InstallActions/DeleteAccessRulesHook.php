<?php

/**
 * Access rules hook for deletion
 */

namespace IvyForms\Services\InstallActions;

use IvyForms\Repository\Permissions\AccessRulesRepository;
use IvyForms\Services\Permissions\AccessRulesRoleCapabilitySynchronizer;

/**
 * Class DeleteAccessRulesHook
 *
 * @package IvyForms\Services\InstallActions
 */
class DeleteAccessRulesHook
{
    /**
     * Delete the access rules and the WordPress capabilities they mirrored.
     *
     * Capabilities are revoked first: the rules are what identify delegated users,
     * so an interrupted uninstall can repeat this step on the next run.
     */
    public static function delete(): void
    {
        self::revokeDelegatedCapabilities();
        delete_option('ivyforms_access_rules');
        delete_option('ivyforms_access_rules_caps_synced_v2');
    }

    /**
     * Remove IvyForms capabilities from non-administrator roles and from every user
     * named in a user-targeted access rule, as if all rules were removed.
     */
    private static function revokeDelegatedCapabilities(): void
    {
        $rules = (new AccessRulesRepository())->getPayload()['rules'];

        AccessRulesRoleCapabilitySynchronizer::syncFromRules(
            [],
            AccessRulesRoleCapabilitySynchronizer::extractUserIdsFromUserRules($rules)
        );
    }
}
