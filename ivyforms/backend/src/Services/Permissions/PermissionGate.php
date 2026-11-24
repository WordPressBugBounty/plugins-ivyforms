<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Permissions;

use WP_User;

/**
 * Checks one catalog permission for the current user.
 *
 * Named gates that combine several keys stay on RoutePermissionService.
 * A single catalog key is checked here, so that class does not gain a public
 * method for every new permission.
 */
class PermissionGate
{
    private PermissionResolver $permissionResolver;

    public function __construct(PermissionResolver $permissionResolver)
    {
        $this->permissionResolver = $permissionResolver;
    }

    public function allows(string $permissionKey, ?int $formId = null): bool
    {
        if (IvyFormsAccess::hasImplicitElevatedAccess()) {
            return true;
        }

        $user = $this->currentUser();
        if (!$user) {
            return false;
        }

        return $this->permissionResolver->userCanIncludingFormScoped($permissionKey, $user, $formId);
    }

    public function canDownloadUploadedFiles(?int $formId = null): bool
    {
        return $this->allows('view_download_uploaded_files', $formId);
    }

    public function currentUser(): ?WP_User
    {
        $user = wp_get_current_user();
        if (!$user instanceof WP_User || (int) $user->ID <= 0) {
            return null;
        }

        return $user;
    }
}
