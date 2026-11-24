<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Routes\Entry;

use IvyForms\Common\Features\Features;
use IvyForms\Controllers\Entry\DownloadEntryFileController;
use IvyForms\Controllers\Entry\DownloadRecipientFileController;
use IvyForms\Services\Entry\UploadedFileRecipientLink;
use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use WP_REST_Server;

/**
 * File downloads behind file access permissions (IVY-1551): the signed link from
 * notification emails and the admin download. Registered by {@see Entry} only while the
 * file-access-permissions flag is on.
 */
class EntryUploadedFile
{
    /**
     * @param callable $canDownloadEntryFiles Permission callback of the admin download:
     *                                        view_download_uploaded_files for the entry's form.
     *
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(
        Container $container,
        string $routeNamespace,
        callable $canDownloadEntryFiles
    ): void {
        // With file password protection released, file routes accept POST as well so an
        // add-on access challenge can post back to the same URL.
        $fileMethods = Features::enabled('file-upload-password')
            ? [WP_REST_Server::READABLE, WP_REST_Server::CREATABLE]
            : WP_REST_Server::READABLE;

        // Signed link from notification emails (public route, the token authorizes)
        register_rest_route(
            $routeNamespace,
            UploadedFileRecipientLink::ROUTE,
            [
                'methods'  => $fileMethods,
                'callback' => [$container->get(DownloadRecipientFileController::class), 'handle'],
                'permission_callback' => '__return_true',
            ]
        );

        register_rest_route(
            $routeNamespace,
            '/entry/(?P<id>\d+)/file',
            [
                'methods'  => $fileMethods,
                'callback' => [$container->get(DownloadEntryFileController::class), 'handle'],
                'permission_callback' => $canDownloadEntryFiles,
            ]
        );
    }
}
