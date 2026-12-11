<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

/**
 * The HTML a rich-text setting of a document may contain. Applied when the setting is
 * saved and again when it is drawn, so a value stored some other way is filtered too.
 */
final class PdfHtmlFilter
{
    private const TEXT_TAGS = [
        'p', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'h1', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote',
    ];

    private const TABLE_TAGS = ['table', 'thead', 'tbody', 'tr'];

    private const STYLE_PROPERTIES = [
        'text-align',
        'color',
        'background-color',
        'font-size',
        'font-weight',
        'width',
        'border',
        'padding',
        'margin',
    ];

    public static function filter(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $onlyDocumentStyles = static function (): array {
            return self::STYLE_PROPERTIES;
        };

        // The filter removes these tags but would leave their code behind as text.
        $html = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $html);

        add_filter('safe_style_css', $onlyDocumentStyles, PHP_INT_MAX);
        $filtered = wp_kses($html, self::allowedHtml(), ['http', 'https', 'mailto', 'tel']);
        remove_filter('safe_style_css', $onlyDocumentStyles, PHP_INT_MAX);

        return trim($filtered);
    }

    /**
     * @return array<string, array<string, bool>>
     */
    private static function allowedHtml(): array
    {
        $style   = ['style' => true];
        $allowed = array_fill_keys(array_merge(self::TEXT_TAGS, self::TABLE_TAGS), $style);

        return array_merge($allowed, [
            'br'  => [],
            'hr'  => [],
            'a'   => ['href' => true, 'style' => true],
            'img' => ['src' => true, 'width' => true, 'height' => true, 'alt' => true],
            'th'  => ['style' => true, 'colspan' => true, 'rowspan' => true],
            'td'  => ['style' => true, 'colspan' => true, 'rowspan' => true],
        ]);
    }
}
