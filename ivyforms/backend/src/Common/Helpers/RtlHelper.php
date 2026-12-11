<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Common\Helpers;

use IvyForms\Common\Features\Features;

/**
 * Right-to-left layout (IVY-1799). There is no setting: forms, the admin app and
 * notification emails follow the direction of the WordPress language (Arabic, Hebrew, Persian, Urdu).
 */
class RtlHelper
{
    /**
     * Whether IvyForms renders right to left on this request.
     */
    public static function isActive(): bool
    {
        return Features::enabled('rtl-support') && is_rtl();
    }

    /**
     * Mirrored value for a stored left/right alignment, so the default "left" sits on the start
     * side and the form mirrors as a whole. Physical, not start/end: phone and date inputs stay
     * left to right inside an RTL form. Other values pass through unchanged.
     */
    public static function mirrorAlignment(string $alignment): string
    {
        if (!self::isActive()) {
            return $alignment;
        }

        $mirrored = ['left' => 'right', 'right' => 'left'];

        return $mirrored[$alignment] ?? $alignment;
    }

    /**
     * A value isolated from the text around it (FSI … PDI), so a phone number or a date keeps its
     * order inside right-to-left text. Unchanged when RTL is off or the value is empty.
     */
    public static function isolate(string $value): string
    {
        if ($value === '' || !self::isActive()) {
            return $value;
        }

        return "\u{2068}" . $value . "\u{2069}";
    }

    /**
     * strtr() for HTML whose replacement values may be isolated (see isolate()). Inside a tag, as in
     * an href, the values go in without the isolates, so a link gets the exact value; text keeps them.
     *
     * @param array<string, string> $replacements
     */
    public static function replaceInHtml(string $html, array $replacements): string
    {
        // A tag ends at the first ">" outside quotes: an attribute value may hold one (title="A > B").
        $tagPattern = '/(<(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>)/';
        $parts = self::isActive() ? preg_split($tagPattern, $html, -1, PREG_SPLIT_DELIM_CAPTURE) : false;
        if ($parts === false) {
            return strtr($html, $replacements);
        }

        $plainReplacements = str_replace(["\u{2068}", "\u{2069}"], '', $replacements);
        $result = '';
        foreach ($parts as $index => $part) {
            // preg_split puts the captured tags at the odd indexes.
            $result .= strtr($part, $index % 2 === 1 ? $plainReplacements : $replacements);
        }

        return $result;
    }
}
