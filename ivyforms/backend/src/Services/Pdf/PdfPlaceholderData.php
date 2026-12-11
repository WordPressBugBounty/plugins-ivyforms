<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Placeholder\PlaceholderService;

/**
 * What the {{…}} tags of one document resolve to: the entry's field values and the general
 * {{wp.*}} data as they were on submission.
 */
final class PdfPlaceholderData
{
    /** @var array<int|string, mixed> */
    private array $fieldData;

    /** @var array<string, mixed> */
    private array $generalData;

    /** @var array<int|string, string> */
    private array $fieldLabels;

    /**
     * @param array<int|string, mixed>  $fieldData
     * @param array<string, mixed>      $generalData
     * @param array<int|string, string> $fieldLabels
     */
    public function __construct(array $fieldData, array $generalData, array $fieldLabels)
    {
        $this->fieldData   = $fieldData;
        $this->generalData = $generalData;
        $this->fieldLabels = $fieldLabels;
    }

    /**
     * Plain text with line breaks kept; the caller escapes it for the document.
     */
    public function toText(string $template): string
    {
        if (strpos($template, '{{') === false) {
            return $template;
        }

        return PlaceholderService::replacePlaceholdersAsText(
            $template,
            $this->fieldData,
            $this->generalData,
            $this->fieldLabels
        );
    }

    public function toSingleLine(string $template): string
    {
        if (strpos($template, '{{') === false) {
            return $template;
        }

        return PlaceholderService::replacePlaceholdersAsSingleLine(
            $template,
            $this->fieldData,
            $this->generalData,
            $this->fieldLabels
        );
    }

    /**
     * For a rich-text setting: every tag becomes its value as escaped text, so nothing from an
     * entry is read as markup. Inside an HTML tag (an href) the value is one line.
     */
    public function toHtml(string $html): string
    {
        if (strpos($html, '{{') === false) {
            return $html;
        }

        $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return '';
        }

        foreach ($parts as $index => $part) {
            $insideTag     = $index % 2 === 1;
            $parts[$index] = (string) preg_replace_callback(
                '/{{[^{}]+}}/',
                function (array $match) use ($insideTag): string {
                    return $insideTag
                        ? esc_attr($this->toSingleLine($match[0]))
                        : nl2br(esc_html($this->toText($match[0])), false);
                },
                $part
            );
        }

        return implode('', $parts);
    }

    /**
     * @return array<string, mixed>
     */
    public function getGeneralData(): array
    {
        return $this->generalData;
    }
}
