<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Fonts;

use IvyForms\Common\Features\Features;
use IvyForms\Services\Settings\SettingsService;

/**
 * Loads the Inter and Roboto fonts from Google Fonts for the admin and the forms, unless the site
 * turned it off in Settings → General. With it off, no IvyForms stylesheet contacts Google and
 * the forms fall back to the next font in their font stack.
 *
 * It enqueues on lite's own asset actions, so every screen that loads the IvyForms styles (admin
 * pages, forms, block editor and Elementor previews, and the Pro screens on top of them) gets the
 * fonts the stylesheet @import used to bring.
 */
final class GoogleFontsLoader
{
    public const RELEASE_FLAG = 'google-fonts-setting';

    /**
     * Key in the general settings; on unless explicitly turned off.
     */
    public const SETTING_KEY = 'google_fonts_enabled';

    public const STYLE_HANDLE = 'ivyforms_google_fonts';

    private const STYLESHEET_URL =
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&family=Roboto:wght@400;500;700&display=swap';

    private SettingsService $settingsService;

    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    public function register(): void
    {
        add_action('ivyforms/admin/enqueue_scripts', [$this, 'enqueue']);
        add_action('ivyforms/shortcode/enqueue_scripts', [$this, 'enqueue']);
    }

    public function enqueue(): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        // No version: Google serves the stylesheet per browser and ignores extra query args.
        wp_enqueue_style(self::STYLE_HANDLE, self::STYLESHEET_URL, [], null);
    }

    public function isEnabled(): bool
    {
        if (!Features::enabled(self::RELEASE_FLAG)) {
            return true;
        }

        return self::coerceStoredEnabled($this->settingsService->getSetting('general', self::SETTING_KEY));
    }

    /**
     * A missing or unreadable value keeps the fonts on; only an explicit "off" turns them off.
     *
     * @param mixed $storedValue
     */
    public static function coerceStoredEnabled($storedValue): bool
    {
        if (is_bool($storedValue)) {
            return $storedValue;
        }

        if (is_int($storedValue) || (is_string($storedValue) && trim($storedValue) !== '')) {
            return filter_var($storedValue, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
        }

        return true;
    }
}
