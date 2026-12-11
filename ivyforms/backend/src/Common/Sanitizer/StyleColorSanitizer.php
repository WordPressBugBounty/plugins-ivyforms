<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Common\Sanitizer;

/**
 * Applies CssSanitizer::sanitizeStrictColor() to every color in a form style settings tree.
 * Mirrors sanitizeStyleColors() in the frontend form style generator.
 */
class StyleColorSanitizer
{
    /**
     * For settings saved before colors were validated on save: a color that is not a single
     * CSS color value becomes '' so it cannot add declarations or rules to the stylesheet.
     *
     * @param array<array-key, mixed> $styleSettings
     * @return array<array-key, mixed>
     */
    public static function sanitizeStyleColors(array $styleSettings): array
    {
        foreach ($styleSettings as $key => $value) {
            if (is_array($value)) {
                $styleSettings[$key] = $key === 'colors'
                    ? array_map(
                        static fn($color) => is_string($color) ? CssSanitizer::sanitizeStrictColor($color) : $color,
                        $value
                    )
                    : self::sanitizeStyleColors($value);
                continue;
            }
            if (is_string($value) && self::isStyleColorKey((string) $key)) {
                $styleSettings[$key] = CssSanitizer::sanitizeStrictColor($value);
            }
        }

        return $styleSettings;
    }

    /**
     * Style setting keys that hold a color (e.g. formBackground, fontColor, quick mode fieldText).
     */
    private static function isStyleColorKey(string $key): bool
    {
        return in_array($key, ['background', 'fieldText', 'buttonText', 'formTitleText'], true)
            || preg_match('/(?:Color|Background)$/', $key) === 1;
    }
}
