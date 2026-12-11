<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

/**
 * A generated document: the file contents and the name to save it under.
 */
final class PdfResult
{
    private string $bytes;

    private string $filename;

    public function __construct(string $bytes, string $filename)
    {
        $this->bytes    = $bytes;
        $this->filename = $filename;
    }

    public function getBytes(): string
    {
        return $this->bytes;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function getSize(): int
    {
        return strlen($this->bytes);
    }
}
