<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Common\Helpers;

/**
 * Normalizes the shortcode attribute name a field listens to.
 *
 * The name is an attribute on `[ivyforms]`, the same idea as a wpDataTables `%VAR1%`
 * slot: the page passes the value, and the field default is replaced only for that
 * render. WordPress lowercases attribute names, so the name is lowercase too. Spaces
 * and hyphens become underscores, so `Event Name` and `event-name` both read `event_name`.
 */
class ShortcodeParameter
{
    public const MAX_LENGTH = 64;

    /**
     * Attributes already consumed by the form shortcode itself.
     *
     * @var string[]
     */
    private const RESERVED = ['id', 'show_title', 'show_description'];

    /**
     * @param mixed $value
     */
    public static function normalize($value): string
    {
        $name = strtolower(sanitize_text_field(is_scalar($value) ? (string) $value : ''));
        $name = (string) preg_replace('/[\s-]+/', '_', $name);
        $name = (string) preg_replace('/[^a-z0-9_]/', '', $name);
        $name = substr($name, 0, self::MAX_LENGTH);
        if ($name === '' || in_array($name, self::RESERVED, true)) {
            return '';
        }

        return $name;
    }
}
