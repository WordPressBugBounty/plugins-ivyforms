<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf\Engine;

use IvyForms\Vendor\Dompdf\Dompdf;
use IvyForms\Vendor\Dompdf\Options;
use Throwable;

/**
 * Renders with Dompdf. The only class that references the library, so replacing it means
 * writing another PdfEngineInterface and changing one container binding.
 */
class DompdfEngine implements PdfEngineInterface
{
    private const POINTS_PER_MM = 2.834645669;

    private const PAGE_NUMBER_FONT_SIZE = 8.0;

    /** Muted grey (RGB 0–1), the colour of the footer text. */
    private const PAGE_NUMBER_COLOR = [0.44, 0.47, 0.51];

    private PdfWorkingDirectory $workingDirectory;

    public function __construct(PdfWorkingDirectory $workingDirectory)
    {
        $this->workingDirectory = $workingDirectory;
    }

    public function render(string $html, PdfEngineOptions $options): string
    {
        try {
            $dompdf = new Dompdf($this->libraryOptions($options));
            $dompdf->setPaper($options->getPaperSize(), $options->getOrientation());
            $dompdf->loadHtml(self::withoutUnrenderableImages($html, extension_loaded('gd')), 'UTF-8');
            $dompdf->render();
            $this->printPageNumbers($dompdf, $options);
            $pdfBytes = (string) $dompdf->output();
        } catch (PdfEngineException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new PdfEngineException('The PDF could not be rendered: ' . $exception->getMessage(), 0, $exception);
        }

        if (strncmp($pdfBytes, '%PDF-', 5) !== 0) {
            throw new PdfEngineException('The PDF library returned no document.');
        }

        return $pdfBytes;
    }

    /**
     * Without the GD extension the library can only place JPEG images and throws on any
     * other, which would lose the whole document. Those images are removed instead.
     */
    public static function withoutUnrenderableImages(string $html, bool $hasGd): string
    {
        if ($hasGd) {
            return $html;
        }

        $filtered = preg_replace_callback(
            '#<img\b[^>]*>#i',
            static function (array $match): string {
                $isJpeg = preg_match(
                    '#\bsrc\s*=\s*(["\'])\s*(?:data:image/jpeg[;,]|[^"\']*\.jpe?g\s*\1)#i',
                    $match[0]
                ) === 1;

                return $isJpeg ? $match[0] : '';
            },
            $html
        );

        return is_string($filtered) ? $filtered : $html;
    }

    /**
     * "Page 2 of 5" needs the page count, which is only known after layout, so it is
     * drawn on the finished pages instead of coming from the document's CSS.
     */
    private function printPageNumbers(Dompdf $dompdf, PdfEngineOptions $options): void
    {
        $format = $options->getPageNumberFormat();
        if ($format === '') {
            return;
        }

        $canvas      = $dompdf->getCanvas();
        $fontMetrics = $dompdf->getFontMetrics();
        $font        = $fontMetrics->getFont($options->getDefaultFont());
        $pageCount   = (string) $canvas->get_page_count();
        $sideMargin  = PdfEngineOptions::MARGIN_SIDE * self::POINTS_PER_MM;

        $horizontal = $sideMargin;
        if ($options->getPageNumberAlignment() === 'right') {
            // Measured with the widest number the document has.
            $widestText = strtr($format, ['{page}' => $pageCount, '{pages}' => $pageCount]);
            $textWidth  = $fontMetrics->getTextWidth($widestText, $font, self::PAGE_NUMBER_FONT_SIZE);
            $horizontal = $canvas->get_width() - $sideMargin - $textWidth;
        }

        $canvas->page_text(
            $horizontal,
            $canvas->get_height() - (PdfEngineOptions::MARGIN_BOTTOM - 10) * self::POINTS_PER_MM,
            strtr($format, ['{page}' => '{PAGE_NUM}', '{pages}' => '{PAGE_COUNT}']),
            $font,
            self::PAGE_NUMBER_FONT_SIZE,
            self::PAGE_NUMBER_COLOR
        );
    }

    /**
     * @throws PdfEngineException When a working folder is missing
     */
    private function libraryOptions(PdfEngineOptions $options): Options
    {
        $fontDirectory = $this->workingDirectory->fontDirectory();

        $libraryOptions = new Options();
        // A document can only reach local files: no http(s), no PHP, no script.
        $libraryOptions->setIsRemoteEnabled(false);
        $libraryOptions->setIsPhpEnabled(false);
        $libraryOptions->setIsJavascriptEnabled(false);
        $libraryOptions->setFontDir($fontDirectory);
        $libraryOptions->setFontCache($fontDirectory);
        $libraryOptions->setTempDir($this->workingDirectory->tempDirectory());
        $libraryOptions->setChroot([
            $this->workingDirectory->uploadsDirectory(),
            $libraryOptions->getRootDir(),
        ]);
        $libraryOptions->setDefaultFont($options->getDefaultFont());
        $libraryOptions->setDefaultPaperSize($options->getPaperSize());
        $libraryOptions->setDefaultPaperOrientation($options->getOrientation());

        return $libraryOptions;
    }
}
