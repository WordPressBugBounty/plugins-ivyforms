<?php

namespace IvyForms\Routes\Dashboard;

use IvyForms\Controllers\Dashboard\GetDashboardOverviewController;
use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use WP_REST_Server;

/**
 * Class Dashboard
 *
 * @package IvyForms\Routes\Dashboard
 */
class Dashboard
{
    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(Container $container, string $routeNamespace): void
    {
        register_rest_route(
            $routeNamespace,
            '/dashboard/overview',
            [
                'methods'  => WP_REST_Server::READABLE,
                'callback' => $container->get(GetDashboardOverviewController::class),
                'permission_callback' => function () {
                    return IvyFormsAccess::canAccessPluginAdminRoutes();
                },
            ]
        );
    }
}
