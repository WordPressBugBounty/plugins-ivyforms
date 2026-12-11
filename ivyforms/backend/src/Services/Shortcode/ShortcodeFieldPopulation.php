<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Shortcode;

use IvyForms\Common\Features\Features;
use IvyForms\Common\Helpers\ShortcodeParameter;

/**
 * Fills fields from extra `[ivyforms]` attributes for one render (IVY-1555).
 *
 * `[ivyforms id="1" event_name="GDPR Workshop"]` pre-fills the field whose shortcode
 * parameter is `event_name`. {@see FieldPrefill} decides how the value applies.
 */
class ShortcodeFieldPopulation
{
    public const FLAG = 'shortcode-prefill';

    /**
     * Extra shortcode attributes, keyed by normalized parameter name. Empty while the
     * shortcode-prefill release flag is off.
     *
     * @param mixed[] $atts
     * @return array<string, string>
     */
    public static function fromShortcodeAtts(array $atts): array
    {
        if (!Features::enabled(self::FLAG)) {
            return [];
        }

        $population = [];
        foreach ($atts as $name => $value) {
            if (!is_string($name) || !is_scalar($value)) {
                continue;
            }
            $parameter = ShortcodeParameter::normalize($name);
            if ($parameter === '') {
                continue;
            }
            // Editors store `&` and quotes in post content as entities (`Q&amp;A`). Decode them
            // so the value can match an option; the sanitizer still strips any markup.
            $text = sanitize_text_field(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($text === '') {
                continue;
            }
            $population[$parameter] = $text;
        }

        return $population;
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

        $parameter = ShortcodeParameter::normalize($field['shortcodeParameter'] ?? '');
        if ($parameter === '' || !isset($population[$parameter])) {
            return $field;
        }

        return FieldPrefill::apply($field, $population[$parameter]);
    }
}
