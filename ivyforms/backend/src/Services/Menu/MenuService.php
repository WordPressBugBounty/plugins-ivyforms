<?php

namespace IvyForms\Services\Menu;

use IvyForms\Common\Features\Features;
use IvyForms\Common\Helpers\PartialLifecycleHelper;
use IvyForms\Common\Helpers\RtlHelper;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Routes\Routes;
use IvyForms\Services\Ai\AiAvailability;
use IvyForms\Services\Entry\EntryRetentionService;
use IvyForms\Services\Payment\PaymentsFeature;
use IvyForms\Services\Settings\SettingsService;
use IvyForms\Services\Pdf\PdfAccessService;
use IvyForms\Services\Pdf\PdfSettingsService;
use IvyForms\Services\Permissions\EditEntriesPermission;
use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Services\Entry\UploadedFileAccessFeature;
use IvyForms\Services\Permissions\PermissionGate;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Renders menu pages
 */
class MenuService
{
    private ?RoutePermissionService $routePermissionService;

    private SettingsService $settingsService;

    private ?PermissionGate $permissionGate;

    public function __construct(
        ?RoutePermissionService $routePermissionService = null,
        ?SettingsService $settingsService = null,
        ?PermissionGate $permissionGate = null
    ) {
        $this->routePermissionService = $routePermissionService;
        $this->settingsService = $settingsService ?? new SettingsService();
        $this->permissionGate = $permissionGate;
    }

    /**
     * Effective IvyForms permissions for the current user, keyed by permission key.
     *
     * Exposed to the frontend so the UI can gate actions (hide "+ Form", etc.) to match
     * the backend permission checks. Backend validation always remains the source of truth.
     *
     * @return array<string, bool>
     */
    private function currentUserPermissions(): array
    {
        $perm = $this->routePermissionService;
        if ($perm === null) {
            return [];
        }

        $permissions = [
            'view_forms_list'      => $perm->canViewForms(),
            'add_edit_forms'       => $perm->canEditForms(),
            'delete_forms'         => $perm->canDeleteForms(),
            'view_entries_admin'   => $perm->canViewEntries(),
            'delete_entries_admin' => $perm->canDeleteEntries(),
            'access_settings_page' => $perm->canAccessSettings(),
        ];

        if (UploadedFileAccessFeature::isEnabled()) {
            $permissions['view_download_uploaded_files'] = $this->permissionGate !== null
                && $this->permissionGate->canDownloadUploadedFiles();
        }

        // Sent with the switch off too (then it follows "View entries"), so the UI has one rule.
        $permissions[EditEntriesPermission::KEY] = $this->permissionGate !== null
            && $this->permissionGate->canEditEntrySubmissions();

        return $permissions;
    }

    /**
     * @return array{available: bool, status: string, actionUrl: string, connectorsUrl: string}
     */
    private function currentAiAvailability(): array
    {
        $status = AiAvailability::getStatus();
        $actionUrl = '';

        if ($status === AiAvailability::STATUS_WORDPRESS_UPDATE_REQUIRED) {
            $actionUrl = AiAvailability::getWordPressUpdateUrl();
        } elseif ($status === AiAvailability::STATUS_AI_CLIENT_MISSING) {
            $actionUrl = AiAvailability::getAiPluginInstallUrl();
        } elseif ($status === AiAvailability::STATUS_TEXT_GENERATION_UNAVAILABLE) {
            $actionUrl = AiAvailability::getConnectorsSettingsUrl();
        }

        return [
            'available' => $status === AiAvailability::STATUS_AVAILABLE,
            'status' => $status,
            'actionUrl' => $actionUrl,
            'connectorsUrl' => AiAvailability::getConnectorsSettingsUrl(),
        ];
    }

    /**
     * Submenu page render function
     * @param string $page
     */
    public function render(string $page): void
    {
        $page = trim($page);
        $scriptId = IVYFORMS_DEV ? 'ivyforms_scripts_dev_vite' : 'ivyforms_script_index';
        $scriptSrc = IVYFORMS_DEV ?
                'http://localhost:5173/src/assets/js/admin/admin.ts' :
            IVYFORMS_URL . 'frontend/dist/admin.js';
        $styleSrc = IVYFORMS_DEV ? '' : IVYFORMS_URL . 'frontend/dist/index.css';
        $scriptVersion = IVYFORMS_DEV ? null : IVYFORMS_VERSION;

        wp_enqueue_script(
            $scriptId,
            $scriptSrc,
            [],
            $scriptVersion,
            true
        );

        // @phpstan-ignore-next-line
        if ($styleSrc) {
            wp_enqueue_style(
                'ivyforms_style_admin',
                IVYFORMS_URL . 'frontend/dist/admin.css',
                [],
                $scriptVersion
            );
            wp_enqueue_style(
                'ivyforms_style_index',
                $styleSrc,
                [],
                $scriptVersion
            );
//            wp_enqueue_style(
//                'ivyforms_font_roboto_regular_woff2',
//                IVYFORMS_URL . 'frontend/dist/Roboto-Regular.woff2',
//                [],
//                $scriptVersion
//            );
//            wp_enqueue_style(
//                'ivyforms_font_roboto_regular_woff',
//                IVYFORMS_URL . 'frontend/dist/Roboto-Regular.woff',
//                [],
//                $scriptVersion
//            );
//            wp_enqueue_style(
//                'ivyforms_font_roboto_medium_woff2',
//                IVYFORMS_URL . 'frontend/dist/Roboto-Medium.woff2',
//                [],
//                $scriptVersion
//            );
//            wp_enqueue_style(
//                'ivyforms_font_roboto_medium_woff',
//                IVYFORMS_URL . 'frontend/dist/Roboto-Medium.woff',
//                [],
//                $scriptVersion
//            );
//            wp_enqueue_style(
//                'ivyforms_font_roboto_bold_woff2',
//                IVYFORMS_URL . 'frontend/dist/Roboto-Bold.woff2',
//                [],
//                $scriptVersion
//            );
//            wp_enqueue_style(
//                'ivyforms_font_roboto_bold_woff',
//                IVYFORMS_URL . 'frontend/dist/Roboto-Bold.woff',
//                [],
//                $scriptVersion
//            );
        }

        $this->localizeScripts($scriptId);

        /**
         * Hook to enqueue additional scripts and styles in admin area
         * @since 0.1.0
         *
         * Arguments:
         *  - string $scriptId The main script handle ID (for dependencies)
         *  - string $page      WordPress admin menu slug (e.g. ivyforms-builder)
         */
        do_action('ivyforms/admin/enqueue_scripts', $scriptId, $page);

        // The welcome-page image picker of the builder (Pro) and the logo of the PDF settings.
        if ($page === 'ivyforms-builder' || ($page === 'ivyforms-settings' && Features::enabled('pdf-generator'))) {
            wp_enqueue_media();
        }

        include IVYFORMS_PATH . '/view/backend/view.php';
    }

    /**
     * Localize all admin data required by the frontend app.
     *
     * @param string $scriptId Main script handle used as the localization target.
     */
    private function localizeScripts(string $scriptId): void
    {
        $settingsStorage = new SettingsService();

        wp_localize_script(
            $scriptId,
            'wpIvySettings',
            $settingsStorage->getFrontendSettings()
        );

        $backendLabels = array_merge(
            BackendStrings::getNewFormStrings(),
            BackendStrings::getStylesFormBuilderStrings(),
            BackendStrings::getSettingsFormBuilderStrings(),
            BackendStrings::getWelcomePageStrings(),
            BackendStrings::getResultsFormBuilderStrings(),
            BackendStrings::getEmptyStatesStrings(),
            BackendStrings::getEntityFormStrings(),
            BackendStrings::getAllFormsStrings(),
            BackendStrings::getDashboardStrings(),
            BackendStrings::getCommonStrings(),
            BackendStrings::getComponentsStrings(),
            BackendStrings::getEntriesStrings(),
            BackendStrings::getIntegrationsStrings(),
            BackendStrings::getExceptionStrings(),
            BackendStrings::getTemplateStrings(),
            BackendStrings::getAiStrings(),
            BackendStrings::getSettingsStrings(),
            BackendStrings::getSecurityStrings(),
            BackendStrings::getPermissionsStrings(),
            BackendStrings::getProUpgradeDialogStrings(),
            BackendStrings::getChangelogStrings(),
            BackendStrings::getPaymentStrings(),
            BackendStrings::getSlackStrings(),
            BackendStrings::getWhatsNewStrings(),
            BackendStrings::getPdfStrings()
        );

        /**
         * Filter backend labels before localizing
         * Allows Pro version to merge additional strings
         *
         * @since 0.1.0
         * @param array $backendLabels Array of backend label strings
         */
        $backendLabels = apply_filters('ivyforms/admin/backend_labels', $backendLabels);

        wp_localize_script(
            $scriptId,
            'wpIvyLabels',
            $backendLabels
        );

        wp_localize_script(
            $scriptId,
            'wpIvyUrls',
            [
                'pluginURL' => IVYFORMS_URL,
                'siteURL'   => esc_url_raw(site_url()),
            ]
        );

        $aiAvailability = $this->currentAiAvailability();

        wp_localize_script(
            $scriptId,
            'wpIvyApiSettings',
            EntryRetentionService::adminScriptData() + [
                'root'             => esc_url_raw(rest_url()),
                'nonce'            => wp_create_nonce('wp_rest'),
                'namespace'        => Routes::$routeNamespace,
                'isAdministrator'  => IvyFormsAccess::currentUserCanAccessPermissionsSettings(),
                'permissions'      => $this->currentUserPermissions(),
                'aiAvailable'      => $aiAvailability['available'],
                'aiStatus'         => $aiAvailability['status'],
                'aiActionUrl'      => $aiAvailability['actionUrl'],
                'aiConnectorsUrl'  => $aiAvailability['connectorsUrl'],
                'paymentsEnabled'  => PaymentsFeature::isEnabled(),
                'slackEnabled'     => Features::enabled('slack'),
                // False for a non-administrator while PDF downloads are for administrators only.
                'pdfDownloadAllowed' => PdfAccessService::allows(
                    (string) (new PdfSettingsService($this->settingsService))->getGlobalSettings()['downloadAccess'],
                    IvyFormsAccess::hasImplicitElevatedAccess(),
                    true
                ),
                // `trash` also waits for its schema, so the admin never offers a Trash the backend refuses.
                'features'         => array_merge(Features::all(), ['trash' => TrashQueryHelper::isTrashEnabled()]),
                // Not-submitted statuses of add-ons, active or not, as status => label (entries lists).
                'partialLifecycleStatuses' => PartialLifecycleHelper::knownStatuses(),
                'rtl'              => RtlHelper::isActive(),
            ]
        );

        wp_localize_script(
            $scriptId,
            'wpIvyDateFormat',
            array_merge(
                $this->settingsService->getDateTimeFormats(),
                ['locale' => get_locale()]
            )
        );
    }
}
