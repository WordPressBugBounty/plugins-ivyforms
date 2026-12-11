<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf\Engine;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Turns one self-contained HTML document into PDF bytes. The implementation is the only
 * code that knows the rendering library.
 */
interface PdfEngineInterface
{
    /**
     * @param string $html A complete document with inline styles. Images are local files
     *                     or data URIs; nothing is fetched over the network.
     *
     * @return string The PDF file contents
     *
     * @throws PdfEngineException When the document cannot be rendered
     */
    public function render(string $html, PdfEngineOptions $options): string;
}
