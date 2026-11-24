<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Dashboard;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Dashboard\DashboardService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Permissions\AdminFormListPermissionService;
use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class GetDashboardOverviewController
 *
 * @package IvyForms\Controllers\Dashboard
 */
class GetDashboardOverviewController extends Controller
{
    private DashboardService $dashboardService;

    private FormService $formService;

    private AdminFormListPermissionService $adminFormListPermissionService;

    public function __construct(
        DashboardService $dashboardService,
        FormService $formService,
        AdminFormListPermissionService $adminFormListPermissionService
    ) {
        $this->dashboardService               = $dashboardService;
        $this->formService                    = $formService;
        $this->adminFormListPermissionService = $adminFormListPermissionService;
    }

    /**
     * Return the analytics summary and supporting data for the Dashboard page.
     *
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     * @throws ForbiddenException
     * @throws QueryExecutionException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        // Delegated users only see counts for the forms they are allowed to manage.
        $visibleFormIds = null;
        if (!IvyFormsAccess::hasImplicitElevatedAccess()) {
            $visibleFormIds = $this->adminFormListPermissionService->filterFormIdsVisibleInAdminLists(
                $this->formService->getAllFormIds()
            );
        }

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => $this->dashboardService->getOverview($visibleFormIds),
        ], 200);
    }
}
