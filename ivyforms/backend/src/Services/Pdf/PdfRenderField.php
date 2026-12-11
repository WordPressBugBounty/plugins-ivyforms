<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

/**
 * One row of a document: a form field with its value as plain text lines, or as an image
 * (a drawn signature). Templates escape the text.
 */
final class PdfRenderField
{
    private int $id;

    private string $type;

    private string $label;

    /** @var string[] */
    private array $lines;

    private ?string $image;

    /**
     * @param string[]    $lines
     * @param string|null $image A local file inside uploads or a checked data URI
     */
    public function __construct(int $id, string $type, string $label, array $lines, ?string $image = null)
    {
        $this->id    = $id;
        $this->type  = $type;
        $this->label = $label;
        $this->lines = array_values(array_map('strval', $lines));
        $this->image = $image;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @return string[]
     */
    public function getLines(): array
    {
        return $this->lines;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function isEmpty(): bool
    {
        return $this->image === null && trim(implode('', $this->lines)) === '';
    }
}
