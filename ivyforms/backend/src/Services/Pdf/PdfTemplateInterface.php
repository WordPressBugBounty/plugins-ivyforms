<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * A PDF layout. Add-ons register their own on the ivyforms/pdf/register_templates filter.
 */
interface PdfTemplateInterface
{
    /**
     * Stable identifier stored with a document, e.g. "standard".
     */
    public function slug(): string;

    /**
     * Translated name shown in the template picker.
     */
    public function label(): string;

    /**
     * The settings this template adds to a document, as a list of
     * {key, type, label, default, help?, options?, fieldTypes?}.
     *
     * @return array<int, array<string, mixed>>
     */
    public function settingsSchema(): array;

    /**
     * Appearance values this template prefers over the global settings, keyed like
     * PdfDocumentConfig::APPEARANCE_KEYS. A document's own override still wins.
     *
     * @return array<string, string|int>
     */
    public function defaultAppearance(): array;

    /**
     * One complete HTML document with inline styles: tables and CSS 2.1 only, every value
     * escaped, images only as the context provides them.
     */
    public function render(PdfRenderContext $context): string;
}
