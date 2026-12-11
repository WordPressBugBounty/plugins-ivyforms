<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Pdf\Engine\PdfEngineOptions;
use IvyForms\Services\Pdf\Engine\PdfWorkingDirectory;

/**
 * Makes the HTML of a PDF showable in a browser frame. The PDF engine reads images
 * from local paths and draws the page margins and the footer itself; a browser does neither.
 */
class PdfBrowserPreview
{
    private PdfWorkingDirectory $workingDirectory;

    public function __construct(PdfWorkingDirectory $workingDirectory)
    {
        $this->workingDirectory = $workingDirectory;
    }

    public function prepare(string $html): string
    {
        $directory = $this->workingDirectory->uploadsDirectory() . '/';
        $baseUrl   = $this->workingDirectory->uploadsUrl() . '/';

        $html = (string) preg_replace_callback(
            '#(<img\b[^>]*?\ssrc=")([^"]+)(")#i',
            static function (array $match) use ($directory, $baseUrl): string {
                $source = html_entity_decode($match[2], ENT_QUOTES);
                if (strpos($source, $directory) !== 0) {
                    return $match[0];
                }

                $relative = implode('/', array_map('rawurlencode', explode('/', substr($source, strlen($directory)))));

                return $match[1] . esc_url($baseUrl . $relative) . $match[3];
            },
            $html
        );

        $style = sprintf(
            // The footer comes first in the markup (the engine repeats it on every page); here it goes last.
            '<style>body{margin:%dmm %dmm %dmm %dmm;display:flex;flex-direction:column;}'
            . '.pdf-footer{order:1;position:static;height:auto;margin-top:10mm;}</style>',
            PdfEngineOptions::MARGIN_TOP,
            PdfEngineOptions::MARGIN_SIDE,
            PdfEngineOptions::MARGIN_BOTTOM,
            PdfEngineOptions::MARGIN_SIDE
        );

        return stripos($html, '</head>') !== false
            ? (string) preg_replace('#</head>#i', $style . '</head>', $html, 1)
            : $style . $html;
    }
}
