<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

/**
 * Finds URLs in submission, placeholder or entry values and rewrites them, whatever form
 * the value has: plain text, HTML, JSON, or JSON inside JSON (a repeater group).
 */
final class UploadedFileUrls
{
    /**
     * One URL character: anything but a space, quote, `&` (an HTML entity), comma, bracket,
     * slash or backslash (a stored file URL contains none of them), or a `\uXXXX` escape,
     * which is how JSON writes a non-ASCII file name (Cyrillic, Greek, ...).
     */
    private const URL_CHARACTER = '(?:[^\s"\'<>&,\[\]\\\\/]|\\\\++u[0-9a-fA-F]{4})';

    /**
     * A URL as written in text, HTML or JSON, where each slash may be escaped (`\/`, or `\\\/`
     * in JSON inside JSON). Every quantifier is possessive: the parts never overlap, so
     * giving characters back never finds another match, and without the saved
     * backtracking positions a very long URL no longer runs out of PCRE's JIT stack.
     */
    private const URL_PATTERN = '#https?:(?:\\\\*+/){2}' . self::URL_CHARACTER . '++(?:\\\\*+/'
        . self::URL_CHARACTER . '*+)*+#i';

    /**
     * $value (a string, or a nested list of them) with every URL replaced by $replace(url);
     * null keeps the URL, and so does a null $replace. The replacement is written with the
     * slash escaping the URL had.
     *
     * @template T
     * @param T $value
     * @param (callable(string): ?string)|null $replace
     * @return T
     */
    public static function replace($value, ?callable $replace)
    {
        if ($replace === null) {
            return $value;
        }

        if (is_string($value)) {
            return self::replaceInText($value, $replace);
        }

        if (is_array($value)) {
            array_walk_recursive($value, static function (&$item) use ($replace): void {
                if (is_string($item)) {
                    $item = self::replaceInText($item, $replace);
                }
            });
        }

        return $value;
    }

    /**
     * @param callable(string): ?string $replace
     */
    private static function replaceInText(string $text, callable $replace): string
    {
        if (stripos($text, 'http') === false) {
            return $text;
        }

        $replaced = preg_replace_callback(
            self::URL_PATTERN,
            static function (array $match) use ($replace): string {
                // Text may close a sentence or bracket right after a link; a stored file name
                // never ends with these characters (sanitize_file_name() strips them).
                $found = rtrim($match[0], '.;:!?)');
                $slash = preg_match('#^https?:(\\\\*/)#i', $found, $prefix) === 1 ? $prefix[1] : '/';
                $replacement = $replace(self::unescape($found));

                return $replacement === null
                    ? $match[0]
                    : str_replace('/', $slash, $replacement) . substr($match[0], strlen($found));
            },
            $text
        );

        // On a PCRE failure keep the text as it was: its file links stay unsigned, but the
        // email or message is not blanked.
        return $replaced ?? $text;
    }

    /**
     * The URL as stored: JSON slash and `\uXXXX` escapes undone.
     */
    private static function unescape(string $url): string
    {
        return preg_replace_callback(
            '#\\\\+u([0-9a-fA-F]{4})#',
            static function (array $match): string {
                $character = json_decode('"\\u' . $match[1] . '"');

                return is_string($character) ? $character : $match[0];
            },
            preg_replace('#\\\\+/#', '/', $url) ?? $url
        ) ?? $url;
    }
}
