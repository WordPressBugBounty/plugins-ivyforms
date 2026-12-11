<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

/**
 * Turns a filename pattern with {{…}} tags into a safe file name ending in .pdf.
 */
class PdfFilenameResolver
{
    private const MAX_NAME_LENGTH = 120;

    public function resolve(string $pattern, PdfPlaceholderData $placeholders, int $entryId): string
    {
        $name = $placeholders->toSingleLine($pattern);
        $name = (string) preg_replace('/\.pdf\s*$/i', '', trim($name));
        // A slash in a value must not become a folder; sanitize_file_name() deals with the rest.
        $name = sanitize_file_name(str_replace(['/', '\\'], '-', $name));
        $name = (string) preg_replace('/\.pdf$/i', '', $name);
        $name = trim($this->truncate($name), '-_. ');

        if ($name === '') {
            $name = 'entry-' . $entryId;
        }

        return $name . '.pdf';
    }

    private function truncate(string $name): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($name, 0, self::MAX_NAME_LENGTH);
        }

        return substr($name, 0, self::MAX_NAME_LENGTH);
    }
}
