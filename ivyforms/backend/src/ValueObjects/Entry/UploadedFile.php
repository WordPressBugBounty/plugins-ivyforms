<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\ValueObjects\Entry;

/**
 * One uploaded entry file that a download route may serve: where it is on disk, how it is
 * named and typed for the browser, and the entry field value it comes from.
 */
final class UploadedFile
{
    private string $path;

    private string $name;

    private string $mime;

    private ?int $size;

    private int $entryId;

    private int $fieldId;

    private int $index;

    /**
     * @param string   $path    Absolute path of the file in entry storage.
     * @param string   $name    File name sent to the browser.
     * @param string   $mime    MIME type detected from the name.
     * @param int|null $size    Size in bytes, null when it could not be read.
     * @param int      $entryId 0 when no entry field refers to the file.
     * @param int      $fieldId 0 when no entry field refers to the file.
     * @param int      $index   Position of the file in the field's value.
     */
    public function __construct(
        string $path,
        string $name,
        string $mime,
        ?int $size,
        int $entryId,
        int $fieldId,
        int $index
    ) {
        $this->path = $path;
        $this->name = $name;
        $this->mime = $mime;
        $this->size = $size;
        $this->entryId = $entryId;
        $this->fieldId = $fieldId;
        $this->index = $index;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getMime(): string
    {
        return $this->mime;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function getEntryId(): int
    {
        return $this->entryId;
    }

    public function getFieldId(): int
    {
        return $this->fieldId;
    }

    public function getIndex(): int
    {
        return $this->index;
    }

    /**
     * The shape add-ons get on ivyforms/entry/file/access_response.
     *
     * @return array{path: string, name: string, mime: string, size: int|null,
     *     entryId: int, fieldId: int, index: int}
     */
    public function toArray(): array
    {
        return [
            'path'    => $this->path,
            'name'    => $this->name,
            'mime'    => $this->mime,
            'size'    => $this->size,
            'entryId' => $this->entryId,
            'fieldId' => $this->fieldId,
            'index'   => $this->index,
        ];
    }
}
