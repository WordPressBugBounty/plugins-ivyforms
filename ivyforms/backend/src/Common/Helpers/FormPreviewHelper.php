<?php

/**
 * FormPreviewHelper - Shared helper for generating form preview data
 *
 * Used by both Gutenberg and Elementor integrations for editor preview rendering.
 *
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Common\Helpers;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use IvyForms\Services\Shortcode\ShortcodeService;

/**
 * Class FormPreviewHelper
 *
 * Generates form data JSON and embedded script tags for editor previews
 *
 * @package IvyForms\Common\Helpers
 */
class FormPreviewHelper
{
    /** Brackets inside JSON strings, as JSON escapes JSON.parse reads back as [ and ]. */
    private const STRING_BRACKET_ESCAPES = [
        '[' => '\\u005b',
        ']' => '\\u005d',
    ];

    /**
     * Generate embedded form data JSON for data attribute
     *
     * @param int $formId
     * @return string
     */
    public static function generateFormDataJson(int $formId): string
    {
        if (empty(ShortcodeService::$formList)) {
            return '';
        }

        $formDataMap = self::filterFormListById($formId);
        if (empty($formDataMap)) {
            return '';
        }

        return self::encodeForPostContent($formDataMap);
    }

    /**
     * Generate embedded JSON script blocks
     *
     * @param int $formId
     * @return string
     */
    public static function generateJsonScripts(int $formId): string
    {
        if (empty(ShortcodeService::$formList)) {
            return '';
        }

        $scripts = '';
        foreach (ShortcodeService::$formList as $counterKey => $payload) {
            if (isset($payload['id']) && (int)$payload['id'] === (int)$formId) {
                $scripts .= self::buildScriptTag($counterKey, $payload);
            }
        }

        return $scripts;
    }

    /**
     * Build a single JSON script tag
     *
     * @param string $counterKey
     * @param array<string, mixed> $payload
     * @return string
     */
    private static function buildScriptTag(string $counterKey, array $payload): string
    {
        $json = str_replace('</script>', '<\/script>', self::encodeForPostContent($payload));
        return '<script type="application/json" class="ivyforms-ssr-data"'
            . ' data-ivyforms-counter="' . esc_attr($counterKey) . '">'
            . $json . '</script>';
    }

    /**
     * JSON for markup that can pass through do_shortcode (post content). Square
     * brackets inside strings become \u005b and \u005d, so no value (a URL
     * parameter, a label) can read as a shortcode tag.
     *
     * @param array<string, mixed> $data
     * @return string Empty when the data cannot be encoded.
     */
    public static function encodeForPostContent(array $data): string
    {
        $json = wp_json_encode($data);

        return $json !== false ? self::escapeBracketsInStrings($json) : '';
    }

    /**
     * One pass over the JSON, without a regex: a pattern over the whole
     * payload hits PCRE's limits on long strings and returns nothing.
     */
    private static function escapeBracketsInStrings(string $json): string
    {
        $escaped = '';
        $offset = 0;
        $length = strlen($json);
        $inString = false;

        while ($offset < $length) {
            // Outside a string only a quote matters; structural [ ] stay as they are.
            $run = strcspn($json, $inString ? '"\\[]' : '"', $offset);
            $escaped .= substr($json, $offset, $run);
            $offset += $run;

            $char = substr($json, $offset, 1);
            if ($char === '\\') {
                // An escape sequence: copy it whole, so \" does not end the string.
                $escaped .= substr($json, $offset, 2);
                $offset += 2;
                continue;
            }

            if ($char === '"') {
                $inString = !$inString;
            }

            $escaped .= self::STRING_BRACKET_ESCAPES[$char] ?? $char;
            $offset++;
        }

        return $escaped;
    }

    /**
     * Filter form list by form ID
     *
     * @param int $formId
     * @return array<string, mixed>
     */
    private static function filterFormListById(int $formId): array
    {
        $formDataMap = [];
        foreach (ShortcodeService::$formList as $counterKey => $payload) {
            if (isset($payload['id']) && (int)$payload['id'] === (int)$formId) {
                $formDataMap[$counterKey] = $payload;
            }
        }
        return $formDataMap;
    }
}
