<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Routes\Entry;

use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Controllers\Entry\EmptyEntriesTrashController;
use IvyForms\Controllers\Entry\PermanentlyDeleteEntriesController;
use IvyForms\Controllers\Entry\RestoreEntriesController;
use IvyForms\Controllers\Entry\TrashAllEntriesController;
use IvyForms\Services\Permissions\RoutePermissionService;
use WP_REST_Server;

/**
 * Trash routes for entries: trash all of a form, restore, permanent delete, empty trash.
 * Moving an entry to Trash reuses `/entry/delete/{id}` and `/entries/delete` in {@see Entry}.
 */
class EntryTrash
{
    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(Container $container, string $routeNamespace): void
    {
        if (!TrashQueryHelper::isTrashEnabled()) {
            return;
        }

        $routePermissionService = $container->get(RoutePermissionService::class);
        $canDeleteEntries       = static function () use ($routePermissionService) {
            return $routePermissionService->canDeleteEntries();
        };

        register_rest_route(
            $routeNamespace,
            '/entries/trash-all',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => $container->get(TrashAllEntriesController::class),
                'permission_callback' => $canDeleteEntries,
            ]
        );

        register_rest_route(
            $routeNamespace,
            '/entries/restore',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => $container->get(RestoreEntriesController::class),
                'permission_callback' => $canDeleteEntries,
            ]
        );

        register_rest_route(
            $routeNamespace,
            '/entries/delete-permanently',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => $container->get(PermanentlyDeleteEntriesController::class),
                'permission_callback' => $canDeleteEntries,
            ]
        );

        register_rest_route(
            $routeNamespace,
            '/entries/empty-trash',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => $container->get(EmptyEntriesTrashController::class),
                'permission_callback' => $canDeleteEntries,
            ]
        );
    }
}
