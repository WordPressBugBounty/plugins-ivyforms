<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Routes\Entry;

use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use IvyForms\Controllers\Entry\EmptySpamEntriesController;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Security\Akismet\AkismetSettingsStore;
use WP_REST_Server;

/**
 * Spam routes for entries (Akismet, IVY-1638), only while its release flag is on. Moving entries
 * into or out of spam reuses the status routes in {@see Entry}.
 */
class EntrySpam
{
    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(Container $container, string $routeNamespace): void
    {
        if (!AkismetSettingsStore::isFeatureEnabled()) {
            return;
        }

        $routePermissionService = $container->get(RoutePermissionService::class);

        register_rest_route(
            $routeNamespace,
            '/entries/spam/empty',
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => $container->get(EmptySpamEntriesController::class),
                'permission_callback' => static function () use ($routePermissionService) {
                    return $routePermissionService->canDeleteEntries();
                },
            ]
        );
    }
}
