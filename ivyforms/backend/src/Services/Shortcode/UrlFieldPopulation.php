<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Shortcode;

use IvyForms\Common\Features\Features;

/**
 * Fills a field from a fixed URL slot, the same idea as wpDataTables wdt_var1–wdt_var9 (IVY-1556).
 *
 * The page URL carries ivy_var1 … ivy_var9. A field listens to one slot.
 * {@see FieldPrefill} decides how the value applies.
 *
 * The values are printed into the form HTML. A page cache that ignores query strings serves the
 * first visitor's prefilled page to everyone else on that URL, so such a cache must vary on (or
 * bypass) ivy_var1 … ivy_var9 for pages that use URL placeholders.
 */
class UrlFieldPopulation
{
    public const FLAG = 'url-prefill';

    public const SLOT_COUNT = 9;

    /**
     * Values currently present on the page URL, keyed by slot name. Empty while the
     * url-prefill release flag is off.
     *
     * @return array<string, string>
     */
    public static function fromRequest(): array
    {
        if (!Features::enabled(self::FLAG)) {
            return [];
        }

        $values = [];
        for ($index = 1; $index <= self::SLOT_COUNT; $index++) {
            $raw = filter_input(INPUT_GET, 'ivy_var' . $index, FILTER_UNSAFE_RAW);
            if (!is_string($raw)) {
                continue;
            }
            $text = sanitize_text_field($raw);
            if ($text === '') {
                continue;
            }
            $values['var' . $index] = $text;
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $field
     * @param array<string, string> $population
     * @return array<string, mixed>
     */
    public static function apply(array $field, array $population): array
    {
        if ($population === []) {
            return $field;
        }

        $slot = $field['urlPlaceholder'] ?? '';
        if (!is_string($slot) || $slot === '' || !isset($population[$slot])) {
            return $field;
        }

        return FieldPrefill::apply($field, $population[$slot]);
    }
}
