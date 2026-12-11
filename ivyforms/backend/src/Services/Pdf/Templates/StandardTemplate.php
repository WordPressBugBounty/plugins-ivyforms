<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf\Templates;

use IvyForms\Services\Pdf\PdfRenderContext;
use IvyForms\Services\Pdf\PdfTemplateInterface;
use IvyForms\Services\Translations\BackendStrings;

/**
 * The entry as a label–value list: title and submission line, logo, intro text, one row
 * per field, footer on every page.
 */
final class StandardTemplate implements PdfTemplateInterface
{
    public function slug(): string
    {
        return 'standard';
    }

    public function label(): string
    {
        return BackendStrings::getPdfStrings()['pdf_template_standard'];
    }

    public function settingsSchema(): array
    {
        return [];
    }

    public function defaultAppearance(): array
    {
        return [];
    }

    public function render(PdfRenderContext $context): string
    {
        return PdfTemplateMarkup::document(
            $context,
            PdfTemplateMarkup::header($context)
            . PdfTemplateMarkup::intro($context)
            . PdfTemplateMarkup::fieldsTable($context, $context->getFields())
        );
    }
}
