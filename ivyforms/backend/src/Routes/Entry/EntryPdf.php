<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Routes\Entry;

use IvyForms\Controllers\Pdf\DownloadEntryPdfController;
use IvyForms\Infrastructure\WP\REST\RestRouteParamReader;
use IvyForms\Services\Pdf\PdfFeature;
use IvyForms\Services\Permissions\PermissionResourceResolver;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use WP_REST_Server;

/**
 * PDF of an entry (IVY-1574). Registers nothing while the pdf-generator flag is off.
 */
class EntryPdf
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

        $routePermissionService     = $container->get(RoutePermissionService::class);
        $permissionResourceResolver = $container->get(PermissionResourceResolver::class);

        register_rest_route(
            $routeNamespace,
            '/entry/(?P<id>\d+)/pdf',
            [
                'methods'  => WP_REST_Server::READABLE,
                'callback' => [$container->get(DownloadEntryPdfController::class), 'handle'],
                // View entries of the entry's form; the controller then applies the PDF access setting.
                'permission_callback' => static function ($request) use (
                    $routePermissionService,
                    $permissionResourceResolver
                ): bool {
                    $entryId = RestRouteParamReader::getPositiveIntParam($request);
                    $formId  = $entryId === null ? null : $permissionResourceResolver->formIdFromEntryId($entryId);

                    return $formId !== null && $routePermissionService->canViewEntries($formId);
                },
            ]
        );
    }
}
