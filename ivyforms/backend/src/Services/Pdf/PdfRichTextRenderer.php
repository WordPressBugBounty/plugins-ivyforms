<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Pdf\Templates\PdfTemplateMarkup;

/**
 * Turns a rich-text setting of a document into markup that is safe to print: tags resolved
 * to escaped values, the HTML filtered again, images limited to local files, and
 * {{all_data}} drawn as the field table instead of the list an email gets.
 */
class PdfRichTextRenderer
{
    private const ALL_DATA_TAG = '{{all_data}}';

    private PdfImageResolver $imageResolver;

    public function __construct(PdfImageResolver $imageResolver)
    {
        $this->imageResolver = $imageResolver;
    }

    public function render(string $html, PdfRenderContext $context): string
    {
        if (trim($html) === '') {
            return '';
        }

        // A random marker, so a submitted value cannot ask for the table.
        $marker   = 'ivyforms-all-data-' . bin2hex(random_bytes(8));
        $html     = str_replace(self::ALL_DATA_TAG, $marker, $html);
        $filtered = PdfHtmlFilter::filter($context->getPlaceholders()->toHtml($html));
        $filtered = $this->withLocalImages($filtered);

        if (strpos($filtered, $marker) !== false) {
            $table    = PdfTemplateMarkup::fieldsTable($context, $context->getFields());
            $filtered = (string) preg_replace('#<p[^>]*>\s*' . $marker . '\s*</p>#', $marker, $filtered);
            $filtered = str_replace($marker, $table, $filtered);
        }

        return '<div class="pdf-rich">' . $filtered . '</div>';
    }

    /**
     * An image that is not a local file is left out, so rendering never reaches the network.
     */
    private function withLocalImages(string $html): string
    {
        if (stripos($html, '<img') === false) {
            return $html;
        }

        return (string) preg_replace_callback('#<img\b[^>]*>#i', function (array $match): string {
            if (preg_match('#\bsrc\s*=\s*(["\'])(.*?)\1#i', $match[0], $source) !== 1) {
                return '';
            }

            $local = $this->imageResolver->resolve(html_entity_decode($source[2], ENT_QUOTES, 'UTF-8'));
            if ($local === null) {
                return '';
            }

            return str_replace($source[0], 'src="' . esc_attr($local) . '"', $match[0]);
        }, $html);
    }
}
