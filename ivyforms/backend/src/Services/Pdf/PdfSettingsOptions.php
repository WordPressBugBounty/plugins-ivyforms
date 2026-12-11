<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Pdf\Engine\PdfEngineOptions;
use IvyForms\Services\Translations\BackendStrings;

/**
 * The choices of the PDF settings with their translated names, for the settings page and
 * for an add-on that offers the same choices per form.
 */
final class PdfSettingsOptions
{
    /**
     * @return array<string, mixed> {paperSize, orientation, fontFamily, direction, downloadAccess:
     *                              list of {value, label}; fontSize: {min, max}}
     */
    public static function all(): array
    {
        $strings = BackendStrings::getPdfStrings();

        return [
            'paperSize'      => self::labelled(PdfEngineOptions::PAPER_SIZES, 'pdf_paper_', $strings),
            'orientation'    => self::labelled(PdfEngineOptions::ORIENTATIONS, 'pdf_orientation_', $strings),
            'fontFamily'     => self::fontFamilies(),
            'direction'      => self::labelled(PdfSettingsService::DIRECTIONS, 'pdf_direction_', $strings),
            'downloadAccess' => self::labelled(PdfSettingsService::DOWNLOAD_ACCESS, 'pdf_access_', $strings),
            'fontSize'       => [
                'min' => PdfSettingsService::MIN_FONT_SIZE,
                'max' => PdfSettingsService::MAX_FONT_SIZE,
            ],
        ];
    }

    /**
     * @param string[]              $values
     * @param array<string, string> $strings
     * @return array<int, array{value: string, label: string}>
     */
    private static function labelled(array $values, string $stringPrefix, array $strings): array
    {
        $options = [];
        foreach ($values as $value) {
            $options[] = ['value' => $value, 'label' => (string) ($strings[$stringPrefix . $value] ?? $value)];
        }

        return $options;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private static function fontFamilies(): array
    {
        $options = [];
        foreach (PdfSettingsService::FONT_FAMILIES as $value => $name) {
            $options[] = ['value' => $value, 'label' => $name];
        }

        return $options;
    }
}
