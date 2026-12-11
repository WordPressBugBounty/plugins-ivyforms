<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf\Templates;

use IvyForms\Services\Pdf\Engine\PdfEngineOptions;
use IvyForms\Services\Pdf\PdfSettingsService;

/**
 * The stylesheet every PDF template starts from: page, type, colours, the header, the
 * label–value table and the footer. CSS 2.1 only, because that is what the PDF library
 * lays out reliably.
 */
final class PdfBaseStyles
{
    /**
     * @param array<string, string|int> $appearance The resolved appearance of the document
     */
    public static function build(array $appearance): string
    {
        $textColor = (string) $appearance['textColor'];
        $rightToLeft = $appearance['direction'] === 'rtl';

        $tokens = [
            '{{marginTop}}'    => (string) PdfEngineOptions::MARGIN_TOP,
            '{{marginSide}}'   => (string) PdfEngineOptions::MARGIN_SIDE,
            '{{marginBottom}}' => (string) PdfEngineOptions::MARGIN_BOTTOM,
            '{{fontFamily}}'   => PdfSettingsService::fontFamilyName((string) $appearance['fontFamily']),
            '{{fontSize}}'     => (string) (int) $appearance['fontSize'],
            '{{textColor}}'    => $textColor,
            '{{headingColor}}' => (string) $appearance['headingColor'],
            '{{accentColor}}'  => (string) $appearance['accentColor'],
            '{{mutedColor}}'   => self::lighten($textColor, 0.4),
            '{{lineColor}}'    => self::lighten($textColor, 0.88),
            '{{direction}}'    => $rightToLeft ? 'rtl' : 'ltr',
            '{{start}}'        => $rightToLeft ? 'right' : 'left',
            '{{end}}'          => $rightToLeft ? 'left' : 'right',
        ];

        return strtr(self::CSS, $tokens);
    }

    /**
     * The colour mixed with white: 0 leaves it as it is, 1 is white.
     */
    public static function lighten(string $hexColor, float $amount): string
    {
        $hex = ltrim($hexColor, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (preg_match('/^[0-9a-fA-F]{6}$/', $hex) !== 1) {
            return $hexColor;
        }

        $amount = max(0.0, min(1.0, $amount));
        $mixed  = '#';
        foreach (str_split($hex, 2) as $channel) {
            $value  = (int) hexdec($channel);
            $mixed .= sprintf('%02x', (int) round($value + (255 - $value) * $amount));
        }

        return $mixed;
    }

    // table-layout: fixed with word-wrap is what keeps a long unbroken value inside its cell.
    private const CSS = <<<'CSS'
@page { margin: {{marginTop}}mm {{marginSide}}mm {{marginBottom}}mm {{marginSide}}mm; }
body {
    margin: 0;
    font-family: "{{fontFamily}}", "DejaVu Sans", sans-serif;
    font-size: {{fontSize}}pt;
    line-height: 1.4;
    color: {{textColor}};
    direction: {{direction}};
    text-align: {{start}};
}
table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td, th { padding: 0; vertical-align: top; text-align: {{start}}; word-wrap: break-word; }
h1, h2, h3, h4 { margin: 0 0 2mm 0; color: {{headingColor}}; }
p { margin: 0 0 2mm 0; }
a { color: {{accentColor}}; }
.pdf-footer {
    position: fixed;
    left: 0;
    right: 0;
    bottom: -14mm;
    height: 9mm;
    padding-top: 2mm;
    padding-{{end}}: 34mm;
    border-top: 1px solid {{lineColor}};
    font-size: 8pt;
    color: {{mutedColor}};
}
.pdf-header td { padding-bottom: 5mm; }
.pdf-title { font-size: 1.8em; font-weight: bold; line-height: 1.2; color: {{headingColor}}; }
.pdf-meta { margin-top: 1.5mm; font-size: 0.8em; color: {{mutedColor}}; }
.pdf-logo { width: 36mm; text-align: {{end}}; }
.pdf-logo img { max-width: 36mm; max-height: 18mm; }
.pdf-intro { padding: 4mm 0; border-top: 1px solid {{lineColor}}; }
.pdf-fields { border-top: 1px solid {{lineColor}}; }
.pdf-fields td { padding: 2.6mm 0; border-bottom: 1px solid {{lineColor}}; }
.pdf-fields .pdf-label { width: 34%; padding-{{end}}: 4mm; font-size: 0.9em; color: {{mutedColor}}; }
.pdf-fields .pdf-value img { max-width: 60mm; max-height: 26mm; }
.pdf-empty { color: {{mutedColor}}; }
.pdf-rich h1 { font-size: 1.8em; }
.pdf-rich h2 { font-size: 1.5em; }
.pdf-rich h3 { font-size: 1.25em; }
.pdf-rich h4 { font-size: 1.1em; }
.pdf-rich h1, .pdf-rich h2, .pdf-rich h3, .pdf-rich h4 { margin: 4mm 0 2mm 0; line-height: 1.25; }
.pdf-rich p { margin: 0 0 3mm 0; }
.pdf-rich ul, .pdf-rich ol { margin: 0 0 3mm 0; padding-{{start}}: 6mm; }
.pdf-rich blockquote {
    margin: 0 0 3mm 0;
    padding-{{start}}: 4mm;
    border-{{start}}: 2px solid {{lineColor}};
    color: {{mutedColor}};
}
.pdf-rich hr { border: 0; border-top: 1px solid {{lineColor}}; margin: 4mm 0; }
.pdf-rich img { max-width: 100%; }
.pdf-rich td, .pdf-rich th { padding: 1.6mm 2mm; }
.pdf-rich .pdf-fields { margin: 0 0 3mm 0; }
.pdf-rich .pdf-fields td { padding: 2.6mm 0; }
CSS;
}
