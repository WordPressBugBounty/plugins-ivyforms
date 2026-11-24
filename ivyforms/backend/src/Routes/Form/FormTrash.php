<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Routes\Form;

use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use IvyForms\Controllers\Form\EmptyFormsTrashController;
use IvyForms\Controllers\Form\PermanentlyDeleteFormsController;
use IvyForms\Controllers\Form\RestoreFormsController;
use IvyForms\Services\Permissions\RoutePermissionService;
use WP_REST_Server;

/**
 * Trash routes for forms: restore, permanent delete, empty trash.
 * Moving a form to Trash reuses `/form/delete/{id}` and `/forms/delete` in {@see Form}.
 */
class FormTrash
{
    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(Container $container, string $routeNamespace): void
    {
        $routePermissionService = $container->get(RoutePermissionService::class);
        $canDeleteForms         = static function () use ($routePermissionService) {
            return $routePermissionService->canDeleteForms();
        };

        register_rest_route(
            $routeNamespace,
            '/forms/restore',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => $container->get(RestoreFormsController::class),
                'permission_callback' => $canDeleteForms,
            ]
        );

        register_rest_route(
            $routeNamespace,
            '/forms/delete-permanently',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => $container->get(PermanentlyDeleteFormsController::class),
                'permission_callback' => $canDeleteForms,
            ]
        );

        register_rest_route(
            $routeNamespace,
            '/forms/empty-trash',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => $container->get(EmptyFormsTrashController::class),
                'permission_callback' => $canDeleteForms,
            ]
        );
    }
}
