<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Common\Helpers;

/**
 * Canonical name of a fixed URL prefill slot, var1 through var9.
 */
class UrlPlaceholderSlot
{
    /**
     * @param mixed $value
     */
    public static function normalize($value): string
    {
        $slot = strtolower(sanitize_text_field(is_scalar($value) ? (string) $value : ''));
        $slot = (string) preg_replace('/[^a-z0-9_]/', '', $slot);
        if (preg_match('/^(?:ivy_)?var([1-9])$/', $slot, $matches) !== 1) {
            return '';
        }

        return 'var' . $matches[1];
    }
}
