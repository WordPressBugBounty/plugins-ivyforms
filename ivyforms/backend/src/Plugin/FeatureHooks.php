<?php

/**
 * Hooks of features that ship behind a release flag.
 *
 * @package IvyForms
 */

namespace IvyForms\Plugin;

use IvyForms\Common\Features\Features;
use IvyForms\Services\Entry\EntryPersonalDataService;
use IvyForms\Services\Entry\Hooks\EntryPersonalDataHook;
use IvyForms\Services\Entry\Hooks\EntryRetentionHook;
use IvyForms\Services\Field\DynamicChoicesHooks;
use IvyForms\Services\Field\DynamicChoicesService;
use IvyForms\Services\Fonts\GoogleFontsLoader;
use IvyForms\Services\Multilingual\MultilingualHooks;
use IvyForms\Services\Placeholder\Hooks\OptionLabelPlaceholderHook;
use IvyForms\Services\Shortcode\Helpers\ShortcodeTranslationHelper;
use IvyForms\Services\Shortcode\ShortcodeService;
use IvyForms\Services\Slack\Hooks\SlackDisconnectHook;
use IvyForms\Services\Slack\Hooks\SlackFormDeleteHook;
use IvyForms\Services\Slack\Hooks\SlackSubmissionHook;
use IvyForms\Services\Submission\UploadedFileAdminNotices;
use IvyForms\Services\Submission\UploadedFileDirectoryGuard;
use IvyForms\Services\Submission\UploadedFileMoveRun;
use IvyForms\Vendor\DI\Container;
use IvyForms\Vendor\DI\DependencyException;
use IvyForms\Vendor\DI\NotFoundException;

/**
 * Registers flagged features' hooks outside Plugin, which keeps Plugin within the PHPMD coupling limit.
 */
class FeatureHooks
{
    private Container $container;

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Hooks added while the plugin boots (before plugins_loaded).
     */
    public static function registerBootHooks(): void
    {
        if (Features::enabled('multilang-support')) {
            MultilingualHooks::registerBootHooks();
        }

        // The private upload folder (IVY-1551); each callback checks its own flag.
        add_action('init', [UploadedFileDirectoryGuard::class, 'ensure'], 1);
        add_action(UploadedFileMoveRun::CONTINUE_HOOK, [UploadedFileDirectoryGuard::class, 'ensure']);
        add_action('admin_notices', [UploadedFileAdminNotices::class, 'renderUnavailableNotice']);
        add_action('admin_notices', [UploadedFileAdminNotices::class, 'renderOwnedElsewhereNotice']);
    }

    /**
     * Register Slack submission, disconnect and form-delete hooks.
     */
    public function registerSlack(): void
    {
        if (!Features::enabled('slack')) {
            return;
        }

        try {
            /** @var SlackSubmissionHook $slackSubmissionHook */
            $slackSubmissionHook = $this->container->get(SlackSubmissionHook::class);
            $slackSubmissionHook->register();

            /** @var SlackDisconnectHook $slackDisconnectHook */
            $slackDisconnectHook = $this->container->get(SlackDisconnectHook::class);
            $slackDisconnectHook->register();

            /** @var SlackFormDeleteHook $slackFormDeleteHook */
            $slackFormDeleteHook = $this->container->get(SlackFormDeleteHook::class);
            $slackFormDeleteHook->register();
        } catch (DependencyException | NotFoundException $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Slack hooks error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Google Fonts load on lite's asset actions; the google-fonts-setting flag only decides
     * whether the General setting can turn them off.
     */
    public function registerGoogleFonts(): void
    {
        try {
            /** @var GoogleFontsLoader $googleFontsLoader */
            $googleFontsLoader = $this->container->get(GoogleFontsLoader::class);
            $googleFontsLoader->register();
        } catch (DependencyException | NotFoundException $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Google Fonts hooks error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Register dynamic choices hooks (IVY-1561): live choice lists, submissions and stored titles.
     */
    public function registerDynamicChoices(): void
    {
        if (!Features::enabled(DynamicChoicesService::FLAG)) {
            return;
        }

        try {
            /** @var DynamicChoicesHooks $dynamicChoicesHooks */
            $dynamicChoicesHooks = $this->container->get(DynamicChoicesHooks::class);
            $dynamicChoicesHooks->register();
        } catch (DependencyException | NotFoundException $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms dynamic choices: ' . $e->getMessage());
            }
        }
    }

    /**
     * Daily automatic deletion of old entries (IVY-1778). Scheduling and the run check the flag
     * themselves, so an event left over from a time the flag was on deletes nothing.
     */
    public function registerEntryRetention(): void
    {
        try {
            /** @var EntryRetentionHook $entryRetentionHook */
            $entryRetentionHook = $this->container->get(EntryRetentionHook::class);
            $entryRetentionHook->register();
        } catch (DependencyException | NotFoundException $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms entry retention hooks error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Entries in the WordPress personal data export and erase tools (IVY-1777).
     */
    public function registerPersonalDataRequests(): void
    {
        if (!EntryPersonalDataService::isEnabled()) {
            return;
        }

        try {
            /** @var EntryPersonalDataHook $personalDataHook */
            $personalDataHook = $this->container->get(EntryPersonalDataHook::class);
            $personalDataHook->register();
        } catch (DependencyException | NotFoundException $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms personal data hooks error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Register multilingual snapshot and string-registration hooks.
     */
    public function registerMultilingual(): void
    {
        if (!Features::enabled('multilang-support')) {
            return;
        }

        try {
            /** @var MultilingualHooks $hooks */
            $hooks = $this->container->get(MultilingualHooks::class);
            $hooks->register();
        } catch (DependencyException | NotFoundException $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Multilingual service error: ' . $e->getMessage());
            }
        }

        try {
            /** @var ShortcodeTranslationHelper $translationHelper */
            $translationHelper = $this->container->get(ShortcodeTranslationHelper::class);
            ShortcodeService::setTranslationHelper($translationHelper);
        } catch (DependencyException | NotFoundException $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms multilingual render: ' . $e->getMessage());
            }
        }
    }

    /**
     * Show option labels instead of stored option values in placeholders.
     */
    public function registerPlaceholderOptionLabels(): void
    {
        if (!Features::enabled('placeholder-option-labels')) {
            return;
        }

        try {
            /** @var OptionLabelPlaceholderHook $optionLabelHook */
            $optionLabelHook = $this->container->get(OptionLabelPlaceholderHook::class);
            $optionLabelHook->register();
        } catch (DependencyException | NotFoundException $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms placeholder option labels: ' . $e->getMessage());
            }
        }
    }
}
