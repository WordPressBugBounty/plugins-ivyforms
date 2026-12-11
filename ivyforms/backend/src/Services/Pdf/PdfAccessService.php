<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Services\Permissions\PermissionResourceResolver;
use IvyForms\Services\Permissions\RoutePermissionService;

/**
 * Who may download the PDF of an entry in the admin.
 */
class PdfAccessService
{
    private PdfSettingsService $settings;

    private RoutePermissionService $routePermissions;

    private PermissionResourceResolver $resourceResolver;

    public function __construct(
        PdfSettingsService $settings,
        RoutePermissionService $routePermissions,
        PermissionResourceResolver $resourceResolver
    ) {
        $this->settings         = $settings;
        $this->routePermissions = $routePermissions;
        $this->resourceResolver = $resourceResolver;
    }

    public function canDownloadEntryPdf(int $entryId): bool
    {
        $formId  = $this->resourceResolver->formIdFromEntryId($entryId);
        $allowed = $formId !== null && self::allows(
            (string) $this->settings->getGlobalSettings()['downloadAccess'],
            IvyFormsAccess::hasImplicitElevatedAccess(),
            $this->routePermissions->canViewEntries($formId)
        );

        /**
         * Whether the current user may download the PDF of an entry.
         *
         * Arguments:
         * - bool $allowed Result of the "Download access" setting and the entry permissions
         * - int  $entryId
         */
        return (bool) apply_filters('ivyforms/pdf/can_download', $allowed, $entryId);
    }

    /**
     * The "Download access" rule: `administrators` narrows the download to site
     * administrators, every other value follows the permission to view the form's entries.
     */
    public static function allows(string $downloadAccess, bool $isAdministrator, bool $canViewEntries): bool
    {
        if ($downloadAccess === 'administrators') {
            return $isAdministrator;
        }

        return $canViewEntries;
    }
}
