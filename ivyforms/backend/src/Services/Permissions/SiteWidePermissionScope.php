<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 */

namespace IvyForms\Services\Permissions;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Keeps site-wide permissions (PermissionCatalog::siteWideKeys()) out of form-scoped rules.
 *
 * Site-wide routes have no form id to match, so a grant limited to specific forms would
 * otherwise unlock the whole page (e.g. global settings) for that user.
 */
final class SiteWidePermissionScope
{
    /**
     * @param mixed[] $rule
     */
    public static function isFormScopedRule(array $rule): bool
    {
        return array_key_exists('form_ids', $rule) && $rule['form_ids'] !== null;
    }

    /**
     * Site-wide keys among $permissions (a form-scoped rule must not contain any).
     *
     * @param list<string> $permissions
     * @return list<string>
     */
    public static function siteWideKeysIn(array $permissions): array
    {
        return array_values(array_intersect(PermissionCatalog::siteWideKeys(), $permissions));
    }

    /**
     * Drops site-wide keys from form-scoped rules saved before such grants were rejected.
     * Rules left without any permission are removed.
     *
     * @param list<array<string,mixed>> $rules
     * @return list<array<string,mixed>>
     */
    public static function stripFromFormScopedRules(array $rules): array
    {
        $cleanRules = [];
        foreach ($rules as $rule) {
            $permissions = $rule['permissions'] ?? null;
            if (!self::isFormScopedRule($rule) || !is_array($permissions)) {
                $cleanRules[] = $rule;
                continue;
            }

            $permissions = PermissionCatalog::sanitize($permissions);
            if (self::siteWideKeysIn($permissions) === []) {
                $cleanRules[] = $rule;
                continue;
            }

            $remaining = array_values(array_diff($permissions, PermissionCatalog::siteWideKeys()));
            if ($remaining === []) {
                continue;
            }
            $rule['permissions'] = $remaining;
            $cleanRules[]        = $rule;
        }

        return $cleanRules;
    }
}
