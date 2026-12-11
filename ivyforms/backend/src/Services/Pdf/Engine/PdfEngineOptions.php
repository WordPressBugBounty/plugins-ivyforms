<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf\Engine;

/**
 * Page setup for one render. Unknown values fall back to the defaults, so a filter or a
 * stored setting cannot hand the library a paper size it does not know.
 */
final class PdfEngineOptions
{
    public const PAPER_SIZES = ['a4', 'letter', 'legal'];

    public const ORIENTATIONS = ['portrait', 'landscape'];

    public const DEFAULT_PAPER_SIZE = 'a4';

    public const DEFAULT_ORIENTATION = 'portrait';

    /** DejaVu Sans covers Latin Extended and Cyrillic; the PDF core fonts do not. */
    public const DEFAULT_FONT = 'DejaVu Sans';

    /** Page margins in millimetres; templates and the page number share them. */
    public const MARGIN_TOP = 18;

    public const MARGIN_SIDE = 16;

    public const MARGIN_BOTTOM = 24;

    private string $paperSize;

    private string $orientation;

    private string $defaultFont;

    private string $pageNumberFormat = '';

    private string $pageNumberAlignment = 'right';

    public function __construct(
        string $paperSize = self::DEFAULT_PAPER_SIZE,
        string $orientation = self::DEFAULT_ORIENTATION,
        string $defaultFont = self::DEFAULT_FONT
    ) {
        $paperSize   = strtolower(trim($paperSize));
        $orientation = strtolower(trim($orientation));
        $defaultFont = trim($defaultFont);

        $this->paperSize   = in_array($paperSize, self::PAPER_SIZES, true) ? $paperSize : self::DEFAULT_PAPER_SIZE;
        $this->orientation = in_array($orientation, self::ORIENTATIONS, true)
            ? $orientation
            : self::DEFAULT_ORIENTATION;
        $this->defaultFont = $defaultFont !== '' ? $defaultFont : self::DEFAULT_FONT;
    }

    public function getPaperSize(): string
    {
        return $this->paperSize;
    }

    public function getOrientation(): string
    {
        return $this->orientation;
    }

    public function getDefaultFont(): string
    {
        return $this->defaultFont;
    }

    /**
     * Text printed at the bottom of every page, with {page} and {pages}; empty prints nothing.
     */
    public function getPageNumberFormat(): string
    {
        return $this->pageNumberFormat;
    }

    /**
     * @return string left or right
     */
    public function getPageNumberAlignment(): string
    {
        return $this->pageNumberAlignment;
    }

    public function withPaperSize(string $paperSize): self
    {
        return $this->copy(new self($paperSize, $this->orientation, $this->defaultFont));
    }

    public function withOrientation(string $orientation): self
    {
        return $this->copy(new self($this->paperSize, $orientation, $this->defaultFont));
    }

    public function withDefaultFont(string $defaultFont): self
    {
        return $this->copy(new self($this->paperSize, $this->orientation, $defaultFont));
    }

    /**
     * @param string $format    For example "Page {page} of {pages}"
     * @param string $alignment left or right; right-to-left documents number on the left
     */
    public function withPageNumbers(string $format, string $alignment = 'right'): self
    {
        $copy = clone $this;
        $copy->pageNumberFormat    = trim($format);
        $copy->pageNumberAlignment = $alignment === 'left' ? 'left' : 'right';

        return $copy;
    }

    private function copy(self $options): self
    {
        $options->pageNumberFormat    = $this->pageNumberFormat;
        $options->pageNumberAlignment = $this->pageNumberAlignment;

        return $options;
    }
}
