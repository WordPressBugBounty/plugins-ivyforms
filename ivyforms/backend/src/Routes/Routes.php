<?php

/**
 * @copyright © Melograno Venture Studio. All rights.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Routes;

use IvyForms\Common\Features\Features;
use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;
use IvyForms\Routes\Ai\AiRoutes;
use IvyForms\Routes\Confirmation\Confirmation;
use IvyForms\Routes\Dashboard\Dashboard;
use IvyForms\Routes\Entry\Entry;
use IvyForms\Routes\Feedback\Feedback;
use IvyForms\Routes\Field\DynamicChoices;
use IvyForms\Routes\Form\Form;
use IvyForms\Routes\Notification\Notification;
use IvyForms\Routes\Template\Template;
use IvyForms\Routes\Settings\Settings;
use IvyForms\Routes\Changelog\Changelog;
use IvyForms\Routes\Integrations\Gutenberg;
use IvyForms\Routes\Integrations\Integrations;
use IvyForms\Routes\Payment\Payment;
use IvyForms\Routes\Slack\Slack;
use IvyForms\Routes\Permissions\Permissions;
use IvyForms\Routes\PublicApi\PublicRoutes;
use IvyForms\Routes\Square\Square;
use IvyForms\Routes\WhatsNew\WhatsNew;
use IvyForms\Services\Field\DynamicChoicesService;

/**
 * Class Routes
 *
 * @package IvyForms\Routes
 */
class Routes
{
    public static string $routeNamespace = 'ivyforms/v1';

    /**
     * @throws DependencyException
     * @throws NotFoundException
     */
    public static function registerRoutes(Container $container): void
    {
        Form::registerRoutes($container, self::$routeNamespace);
        if (Features::enabled(DynamicChoicesService::FLAG)) {
            DynamicChoices::registerRoutes($container, self::$routeNamespace);
        }
        Notification::registerRoutes($container, self::$routeNamespace);
        Confirmation::registerRoutes($container, self::$routeNamespace);
        Entry::registerRoutes($container, self::$routeNamespace);
        Template::registerRoutes($container, self::$routeNamespace);
        Settings::registerRoutes($container, self::$routeNamespace);
        Changelog::registerRoutes($container, self::$routeNamespace);
        // The header notifications drawer reads the latest video from the same feed.
        if (Features::enabled('whats-new-page') || Features::enabled('header-notifications')) {
            WhatsNew::registerRoutes($container, self::$routeNamespace);
        }
        if (Features::enabled('dashboard-page')) {
            Dashboard::registerRoutes($container, self::$routeNamespace);
        }
        AiRoutes::registerRoutes($container, self::$routeNamespace);

        /**
         * Register integration-specific routes before the generic /integrations/{slug} route
         * so paths like /integrations/google-sheets are not captured as a slug lookup.
         */
        do_action('ivyforms/rest/register_additional_routes', $container, self::$routeNamespace);

        if (Features::enabled('slack')) {
            Slack::registerRoutes($container, self::$routeNamespace);
        }
        Integrations::registerRoutes($container, self::$routeNamespace);
        Gutenberg::registerRoutes($container, self::$routeNamespace);
        Feedback::registerRoutes($container, self::$routeNamespace);
        Square::registerWebhookRoute($container, self::$routeNamespace);
        if (Features::enabled('square')) {
            Square::registerRoutes($container, self::$routeNamespace);
        }
        Payment::registerRoutes($container, self::$routeNamespace);
        Permissions::registerRoutes($container, self::$routeNamespace);

        PublicRoutes::registerExtensionHook($container);
    }
}
