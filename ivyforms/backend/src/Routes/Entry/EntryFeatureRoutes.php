<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Routes\Entry;

use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;

/**
 * Entry routes that belong to a feature behind a release flag. Each class registers nothing
 * while its feature is off.
 */
class EntryFeatureRoutes
{
    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(Container $container, string $routeNamespace): void
    {
        EntryTrash::registerRoutes($container, $routeNamespace);
        EntrySpam::registerRoutes($container, $routeNamespace);
        EntryPdf::registerRoutes($container, $routeNamespace);
    }
}
