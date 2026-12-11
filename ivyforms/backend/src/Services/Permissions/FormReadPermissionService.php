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
 * Read access to one form's structure for the current user (GET form REST route, form preview).
 */
final class FormReadPermissionService
{
    private AdminFormListPermissionService $adminFormListPermissionService;

    private RoutePermissionService $routePermissionService;

    public function __construct(
        AdminFormListPermissionService $adminFormListPermissionService,
        RoutePermissionService $routePermissionService
    ) {
        $this->adminFormListPermissionService = $adminFormListPermissionService;
        $this->routePermissionService         = $routePermissionService;
    }

    /**
     * Forms access to this form, or entries access to it: entry-only delegates need the form
     * structure to render entry details.
     */
    public function canReadForm(int $formId): bool
    {
        return $this->adminFormListPermissionService->canAccessFormInAdminLists($formId)
            || $this->routePermissionService->canViewEntries($formId);
    }
}
