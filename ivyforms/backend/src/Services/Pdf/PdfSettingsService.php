<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Pdf\Engine\PdfEngineOptions;
use IvyForms\Services\Settings\SettingsService;

/**
 * The global PDF settings (category "pdf" of the IvyForms settings) and the one place
 * where a document's values are resolved: its own override, then the template's default,
 * then the global setting, then the built-in default.
 *
 * Stored values are validated on every read. Installs that never opened the settings page
 * have nothing stored and get the defaults.
 */
class PdfSettingsService
{
    public const CATEGORY = 'pdf';

    /** Font setting => font family as the PDF library knows it. */
    public const FONT_FAMILIES = [
        'dejavu-sans'  => 'DejaVu Sans',
        'dejavu-serif' => 'DejaVu Serif',
        'dejavu-mono'  => 'DejaVu Sans Mono',
        'helvetica'    => 'Helvetica',
        'times'        => 'Times',
        'courier'      => 'Courier',
    ];

    public const DIRECTIONS = ['ltr', 'rtl'];

    public const DOWNLOAD_ACCESS = ['entry_viewers', 'administrators'];

    public const MIN_FONT_SIZE = 8;

    public const MAX_FONT_SIZE = 16;

    /** Settings whose text keeps its line breaks. */
    private const MULTILINE_KEYS = ['businessAddress', 'footerText'];

    /** Text and brand colours of the admin design tokens (text-light-0, ivy-0). Headings are in the brand colour. */
    public const DEFAULTS = [
        'paperSize'       => PdfEngineOptions::DEFAULT_PAPER_SIZE,
        'orientation'     => PdfEngineOptions::DEFAULT_ORIENTATION,
        'fontFamily'      => 'dejavu-sans',
        'fontSize'        => 10,
        'textColor'       => '#212832',
        'headingColor'    => '#06a192',
        'accentColor'     => '#06a192',
        'direction'       => 'ltr',
        'filenamePattern' => '{{wp.form_name}}-{{wp.entry_id}}',
        'footerText'      => '',
        'logoId'          => 0,
        'businessName'    => '',
        'businessAddress' => '',
        'businessEmail'   => '',
        'businessPhone'   => '',
        'businessWebsite' => '',
        'businessTaxId'   => '',
        'downloadAccess'  => 'entry_viewers',
        'allowEntryOwner' => true,
        'linkExpiryHours' => 168,
    ];

    private const BUSINESS_KEYS = [
        'businessName',
        'businessAddress',
        'businessEmail',
        'businessPhone',
        'businessWebsite',
        'businessTaxId',
    ];

    private SettingsService $settingsService;

    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    /**
     * @return array<string, mixed> Every DEFAULTS key with a valid value
     */
    public function getGlobalSettings(): array
    {
        $stored = $this->settingsService->getCategorySettings(self::CATEGORY);

        return self::sanitize(is_array($stored) ? $stored : []);
    }

    /**
     * Stores the settings sent by the settings page. Text is cleaned here, because the
     * generic settings route would also remove the line breaks of an address.
     *
     * @param array<string, mixed> $submitted
     * @return array<string, mixed> The settings as they are stored
     */
    public function save(array $submitted): array
    {
        foreach (array_merge(self::BUSINESS_KEYS, ['footerText', 'filenamePattern']) as $key) {
            if (!array_key_exists($key, $submitted)) {
                continue;
            }

            $text = self::text($submitted[$key]);
            $submitted[$key] = in_array($key, self::MULTILINE_KEYS, true)
                ? sanitize_textarea_field($text)
                : sanitize_text_field($text);
        }

        $settings = self::sanitize($submitted);
        $this->settingsService->setCategorySettings(self::CATEGORY, $settings);

        return $settings;
    }

    /**
     * The appearance a document is rendered with.
     *
     * @param array<string, mixed> $templateDefaults What the template prefers (a certificate is landscape)
     * @return array<string, string|int> Every PdfDocumentConfig::APPEARANCE_KEYS key
     */
    public function resolveAppearance(PdfDocumentConfig $config, array $templateDefaults = []): array
    {
        $global     = $this->getGlobalSettings();
        $overrides  = $config->getAppearance();
        $appearance = [];

        foreach (PdfDocumentConfig::APPEARANCE_KEYS as $key) {
            $appearance[$key] = self::firstValid($key, [
                $overrides[$key] ?? null,
                $templateDefaults[$key] ?? null,
                $global[$key],
            ]);
        }

        return $appearance;
    }

    public function resolveFooterText(PdfDocumentConfig $config): string
    {
        $footerText = $config->getFooterText();

        return $footerText ?? (string) $this->getGlobalSettings()['footerText'];
    }

    public function resolveFilenamePattern(PdfDocumentConfig $config): string
    {
        $pattern = trim($config->getFilename());

        return $pattern !== '' ? $pattern : (string) $this->getGlobalSettings()['filenamePattern'];
    }

    /**
     * @return array{logoId: int, name: string, address: string, email: string, phone: string,
     *               website: string, taxId: string}
     */
    public function getBusiness(): array
    {
        $global = $this->getGlobalSettings();

        return [
            'logoId'  => (int) $global['logoId'],
            'name'    => (string) $global['businessName'],
            'address' => (string) $global['businessAddress'],
            'email'   => (string) $global['businessEmail'],
            'phone'   => (string) $global['businessPhone'],
            'website' => (string) $global['businessWebsite'],
            'taxId'   => (string) $global['businessTaxId'],
        ];
    }

    public static function fontFamilyName(string $fontFamily): string
    {
        return self::FONT_FAMILIES[$fontFamily] ?? self::FONT_FAMILIES[self::DEFAULTS['fontFamily']];
    }

    /**
     * Every setting with a valid value: the stored one when it passes validation, the default otherwise.
     *
     * @param array<string, mixed> $stored
     * @return array<string, mixed>
     */
    public static function sanitize(array $stored): array
    {
        $settings = self::DEFAULTS;

        foreach (PdfDocumentConfig::APPEARANCE_KEYS as $key) {
            $settings[$key] = self::firstValid($key, [$stored[$key] ?? null]);
        }

        foreach (array_merge(self::BUSINESS_KEYS, ['footerText']) as $key) {
            $settings[$key] = self::text($stored[$key] ?? null);
        }

        $pattern = trim(self::text($stored['filenamePattern'] ?? null));
        if ($pattern !== '') {
            $settings['filenamePattern'] = $pattern;
        }

        $settings['logoId'] = max(0, self::integer($stored['logoId'] ?? null, 0));
        $settings['linkExpiryHours'] = max(
            1,
            min(8760, self::integer($stored['linkExpiryHours'] ?? null, self::DEFAULTS['linkExpiryHours']))
        );

        return array_merge($settings, self::access($stored));
    }

    /**
     * One appearance value as a document may store it: the value when it is allowed for
     * the key, null (inherit) otherwise.
     *
     * @param mixed $value
     * @return string|int|null
     */
    public static function appearanceValue(string $key, $value)
    {
        return in_array($key, PdfDocumentConfig::APPEARANCE_KEYS, true)
            ? self::validAppearanceValue($key, $value)
            : null;
    }

    /**
     * @param array<string, mixed> $stored
     * @return array{downloadAccess: string, allowEntryOwner: bool}
     */
    private static function access(array $stored): array
    {
        $downloadAccess = $stored['downloadAccess'] ?? null;

        return [
            'downloadAccess'  => in_array($downloadAccess, self::DOWNLOAD_ACCESS, true)
                ? $downloadAccess
                : self::DEFAULTS['downloadAccess'],
            'allowEntryOwner' => array_key_exists('allowEntryOwner', $stored)
                ? filter_var($stored['allowEntryOwner'], FILTER_VALIDATE_BOOLEAN)
                : self::DEFAULTS['allowEntryOwner'],
        ];
    }

    /**
     * @param mixed $value
     */
    private static function text($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param mixed $value
     */
    private static function integer($value, int $default): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * @param array<int, mixed> $candidates In order of precedence
     * @return string|int
     */
    private static function firstValid(string $key, array $candidates)
    {
        foreach ($candidates as $candidate) {
            $valid = self::validAppearanceValue($key, $candidate);
            if ($valid !== null) {
                return $valid;
            }
        }

        return self::DEFAULTS[$key];
    }

    /**
     * @param mixed $value
     * @return string|int|null Null when the value is missing or not allowed for the key
     */
    private static function validAppearanceValue(string $key, $value)
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        if ($key === 'fontSize') {
            return self::validFontSize($value);
        }

        $value = strtolower(trim((string) $value));
        if (in_array($key, ['textColor', 'headingColor', 'accentColor'], true)) {
            return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/', $value) === 1 ? $value : null;
        }

        $allowed = [
            'paperSize'   => PdfEngineOptions::PAPER_SIZES,
            'orientation' => PdfEngineOptions::ORIENTATIONS,
            'fontFamily'  => array_keys(self::FONT_FAMILIES),
            'direction'   => self::DIRECTIONS,
        ];

        return in_array($value, $allowed[$key] ?? [], true) ? $value : null;
    }

    /**
     * @param string|int $value
     */
    private static function validFontSize($value): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }

        $size = (int) $value;

        return $size >= self::MIN_FONT_SIZE && $size <= self::MAX_FONT_SIZE ? $size : null;
    }
}
