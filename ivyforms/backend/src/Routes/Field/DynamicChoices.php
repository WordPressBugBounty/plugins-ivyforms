<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Routes\Field;

use IvyForms\Controllers\Field\GetDynamicChoicesController;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use WP_REST_Server;

/**
 * Dynamic choice source routes.
 */
class DynamicChoices
{
    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(Container $container, string $routeNamespace): void
    {
        $routePermissionService = $container->get(RoutePermissionService::class);

        register_rest_route(
            $routeNamespace,
            '/dynamic-choices',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => $container->get(GetDynamicChoicesController::class),
                'permission_callback' => static function () use ($routePermissionService) {
                    return $routePermissionService->canEditForms()
                        || $routePermissionService->canViewEntries();
                },
                'args' => [
                    'source' => [
                        'required' => false,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                    'target' => [
                        'required' => false,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                ],
            ]
        );
    }
}
