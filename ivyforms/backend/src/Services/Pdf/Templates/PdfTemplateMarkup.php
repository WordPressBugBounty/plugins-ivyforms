<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf\Templates;

use IvyForms\Services\Pdf\PdfRenderContext;
use IvyForms\Services\Pdf\PdfRenderField;
use IvyForms\Services\Translations\BackendStrings;

/**
 * The building blocks templates share: the document shell, the header with the logo, the
 * label–value table and the footer. Everything that comes from an entry, a form or a
 * setting is escaped here.
 */
final class PdfTemplateMarkup
{
    /**
     * A complete HTML document around the template's body.
     *
     * @param string $body     Markup built from the methods of this class
     * @param string $extraCss Rules the template adds to the base stylesheet
     */
    public static function document(PdfRenderContext $context, string $body, string $extraCss = ''): string
    {
        $appearance = $context->getAppearance();
        $direction  = $appearance['direction'] === 'rtl' ? 'rtl' : 'ltr';

        // A fixed element repeats on every page only when it comes before the content.
        return '<!DOCTYPE html>'
            . '<html lang="' . esc_attr((string) get_bloginfo('language')) . '" dir="' . $direction . '">'
            . '<head><meta charset="utf-8">'
            . '<title>' . esc_html($context->getHeaderText()) . '</title>'
            . '<style>' . PdfBaseStyles::build($appearance) . $extraCss . '</style>'
            . '</head><body>'
            . self::footer($context)
            . $body
            . '</body></html>';
    }

    /**
     * The title with the submission line under it, and the logo on the far side.
     */
    public static function header(PdfRenderContext $context): string
    {
        $title = '<td><div class="pdf-title">' . esc_html($context->getHeaderText()) . '</div>'
            . '<div class="pdf-meta">' . esc_html(self::submissionLine($context)) . '</div></td>';

        $logo = $context->getLogo();
        $logoCell = $logo !== null
            ? '<td class="pdf-logo"><img src="' . esc_attr($logo) . '" alt=""></td>'
            : '';

        return '<table class="pdf-header"><tr>' . self::inReadingOrder($context, $title, $logoCell) . '</tr></table>';
    }

    public static function intro(PdfRenderContext $context): string
    {
        $body = $context->getBodyText();

        return $body !== '' ? '<div class="pdf-intro">' . self::text($body) . '</div>' : '';
    }

    /**
     * @param PdfRenderField[] $fields
     */
    public static function fieldsTable(PdfRenderContext $context, array $fields): string
    {
        if ($fields === []) {
            return '';
        }

        $rows = '';
        foreach ($fields as $field) {
            $rows .= '<tr>' . self::inReadingOrder(
                $context,
                '<td class="pdf-label">' . esc_html($field->getLabel()) . '</td>',
                '<td class="pdf-value">' . self::fieldValue($field) . '</td>'
            ) . '</tr>';
        }

        return '<table class="pdf-fields">' . $rows . '</table>';
    }

    public static function fieldValue(PdfRenderField $field): string
    {
        $image = $field->getImage();
        if ($image !== null) {
            return '<img src="' . esc_attr($image) . '" alt="">';
        }

        if ($field->isEmpty()) {
            return '<span class="pdf-empty">&mdash;</span>';
        }

        return implode('<br>', array_map('esc_html', $field->getLines()));
    }

    /**
     * Plain text as escaped HTML with its line breaks kept.
     */
    public static function text(string $text): string
    {
        return nl2br(esc_html($text), false);
    }

    public static function submissionLine(PdfRenderContext $context): string
    {
        $number = sprintf(
            BackendStrings::getPdfStrings()['pdf_submission_number'],
            $context->isSample() ? 1 : $context->getEntryId()
        );

        return $number . ' · ' . $context->getEntryDate();
    }

    private static function footer(PdfRenderContext $context): string
    {
        return '<div class="pdf-footer">' . self::text($context->getFooterText()) . '</div>';
    }

    /**
     * The library does not mirror table columns for right-to-left text, so the cells are
     * written in the order they are read.
     */
    public static function inReadingOrder(PdfRenderContext $context, string $first, string $second): string
    {
        return $context->getAppearance()['direction'] === 'rtl' ? $second . $first : $first . $second;
    }
}
