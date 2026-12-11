<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Routes\Settings;

use IvyForms\Controllers\Pdf\GetPdfSettingsController;
use IvyForms\Controllers\Pdf\UpdatePdfSettingsController;
use IvyForms\Services\Pdf\PdfFeature;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use WP_REST_Server;

/**
 * Global PDF settings (IVY-1576). Registers nothing while the pdf-generator flag is off.
 */
class PdfSettings
{
    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(Container $container, string $routeNamespace): void
    {
        if (!PdfFeature::isEnabled()) {
            return;
        }

        $routePermissionService = $container->get(RoutePermissionService::class);
        $canAccessSettings      = static function () use ($routePermissionService): bool {
            return $routePermissionService->canAccessSettings();
        };

        register_rest_route(
            $routeNamespace,
            '/pdf/settings',
            [
                [
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => $container->get(GetPdfSettingsController::class),
                    'permission_callback' => $canAccessSettings,
                ],
                [
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => $container->get(UpdatePdfSettingsController::class),
                    'permission_callback' => $canAccessSettings,
                ],
            ]
        );
    }
}
