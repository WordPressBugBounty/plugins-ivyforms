<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 */

namespace IvyForms\Services\Permissions;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit;
}

use IvyForms\Repository\Permissions\AccessRulesRepository;
use WP_User;

/**
 * When a delegated user creates a form while limited to specific forms, give them access to the new
 * form so they can continue editing it. Only the creator gets it: their own user rules are extended,
 * and access coming from a role rule is granted through a user rule, because widening a role rule
 * would hand the form to every member of that role.
 */
final class AccessRulesFormScopeExtender
{
    /** Site-wide permission; never part of a form-scoped rule */
    private const SITE_WIDE_PERMISSION = 'access_settings_page';

    private AccessRulesRepository $accessRulesRepository;

    private PermissionResolver $permissionResolver;

    public function __construct(
        AccessRulesRepository $accessRulesRepository,
        PermissionResolver $permissionResolver
    ) {
        $this->accessRulesRepository = $accessRulesRepository;
        $this->permissionResolver    = $permissionResolver;
    }

    public function appendCreatedFormToCurrentUserScope(int $formId): void
    {
        $user = $this->resolveCurrentUserForScopeAppend($formId);
        if ($user === null) {
            return;
        }

        $payload = $this->accessRulesRepository->getPayload();
        $rules   = $payload['rules'];
        $changed = $this->appendFormIdToUserScopedRules($rules, $formId, $user);

        $rolePermissions = $this->collectScopedRolePermissions($rules, $user);
        if ($rolePermissions !== [] && $this->grantFormToCreator($rules, $formId, $user, $rolePermissions)) {
            $changed = true;
        }

        if ($changed) {
            $this->persistUpdatedRules($rules);
        }
    }

    private function resolveCurrentUserForScopeAppend(int $formId): ?WP_User
    {
        if ($formId <= 0 || IvyFormsAccess::hasImplicitElevatedAccess()) {
            return null;
        }

        $user = wp_get_current_user();
        if (!$user instanceof WP_User || (int) $user->ID <= 0) {
            return null;
        }

        if (user_can($user, IvyFormsAccess::CAP_MANAGE_ALL)) {
            return null;
        }

        if ($this->permissionResolver->userCan('add_edit_forms', $user, $formId)) {
            return null;
        }

        return $user;
    }

    /**
     * @param list<array<string,mixed>> $rules
     */
    private function appendFormIdToUserScopedRules(array &$rules, int $formId, WP_User $user): bool
    {
        $changed = false;
        $now     = time();

        foreach ($rules as $index => $rule) {
            $isUserRule = is_array($rule) && ($rule['type'] ?? '') === 'user';
            if (!$isUserRule || !$this->ruleGrantsAddEditForUser($rule, $user)) {
                continue;
            }

            if ($this->appendFormIdToRule($rules, $index, $formId, $now)) {
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * Permissions the user's form-scoped role rules grant (only rules that allow creating forms).
     *
     * @param list<array<string,mixed>> $rules
     * @return list<string>
     */
    private function collectScopedRolePermissions(array $rules, WP_User $user): array
    {
        $permissions = [];
        foreach ($rules as $rule) {
            if (
                !is_array($rule)
                || ($rule['type'] ?? '') !== 'role'
                || !is_array($rule['form_ids'] ?? null)
                || !$this->ruleGrantsAddEditForUser($rule, $user)
            ) {
                continue;
            }
            $permissions = array_merge($permissions, (array) $rule['permissions']);
        }

        return PermissionCatalog::sanitizeWithDependencies(array_diff($permissions, [self::SITE_WIDE_PERMISSION]));
    }

    /**
     * Give the creator the role-derived permissions on the new form through a user rule: reuse their
     * user rule with exactly these permissions, or add one.
     *
     * @param list<array<string,mixed>> $rules
     * @param list<string> $permissions
     */
    private function grantFormToCreator(array &$rules, int $formId, WP_User $user, array $permissions): bool
    {
        $now = time();
        foreach ($rules as $index => $rule) {
            if (
                is_array($rule)
                && ($rule['type'] ?? '') === 'user'
                && AccessRuleMatcher::matchesUser($rule, $user)
                && PermissionCatalog::sanitizeWithDependencies((array) ($rule['permissions'] ?? [])) === $permissions
                && is_array($rule['form_ids'] ?? null)
            ) {
                return $this->appendFormIdToRule($rules, $index, $formId, $now);
            }
        }

        $rules[] = [
            'id'          => 'creator-' . wp_generate_uuid4(),
            'type'        => 'user',
            'user_id'     => (int) $user->ID,
            'permissions' => $permissions,
            'form_ids'    => [$formId],
            'created_at'  => $now,
            'updated_at'  => $now,
        ];

        return true;
    }

    /**
     * @param list<array<string,mixed>> $rules
     */
    private function appendFormIdToRule(array &$rules, int $index, int $formId, int $updatedAt): bool
    {
        $formIds = $rules[$index]['form_ids'] ?? null;
        if (!is_array($formIds) || $formIds === []) {
            return false;
        }

        $normalizedIds = array_values(array_unique(array_map('intval', $formIds)));
        if (in_array($formId, $normalizedIds, true)) {
            return false;
        }

        $normalizedIds[]             = $formId;
        $rules[$index]['form_ids']   = $normalizedIds;
        $rules[$index]['updated_at'] = $updatedAt;

        return true;
    }

    /**
     * @param list<array<string,mixed>> $rules
     */
    private function persistUpdatedRules(array $rules): void
    {
        $previousUserIds = AccessRulesRoleCapabilitySynchronizer::extractUserIdsFromUserRules($rules);
        $this->accessRulesRepository->saveRules($rules);
        AccessRulesRoleCapabilitySynchronizer::syncFromRules($rules, $previousUserIds);
        $this->permissionResolver->invalidateCache();
    }

    /**
     * @param array<string,mixed> $rule
     */
    private function ruleGrantsAddEditForUser(array $rule, WP_User $user): bool
    {
        $permissions = isset($rule['permissions']) && is_array($rule['permissions'])
            ? PermissionCatalog::sanitize($rule['permissions'])
            : [];

        if (!in_array('add_edit_forms', $permissions, true)) {
            return false;
        }

        $ruleType = (string) ($rule['type'] ?? '');
        if ($ruleType === 'user') {
            return AccessRuleMatcher::matchesUser($rule, $user);
        }
        if ($ruleType === 'role') {
            return AccessRuleMatcher::matchesRole($rule, $user);
        }

        return false;
    }
}
