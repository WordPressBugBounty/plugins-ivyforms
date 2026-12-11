<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Entry\UploadedFileStoredValue;
use IvyForms\Services\Payment\ProductSubmissionSnapshotHelper;

/**
 * Turns a stored entry value into what a document prints: text lines, or an image for a
 * drawn signature. Mirrors what the entry screen shows (option labels instead of stored
 * option values, file names, the product summary).
 */
class PdfFieldValueFormatter
{
    private const MULTIPLE_CHOICE_TYPES = ['checkbox', 'multi-select'];

    private const SINGLE_CHOICE_TYPES = ['radio', 'select'];

    private const SIGNATURE_TYPE = 'signature';

    private PdfImageResolver $imageResolver;

    public function __construct(PdfImageResolver $imageResolver)
    {
        $this->imageResolver = $imageResolver;
    }

    /**
     * @param array<string, mixed> $field    A field as FieldService::getAllFieldsWithOptions() returns it
     * @param mixed                $value    The entry value after the entry formatting filters
     * @param string               $currency Currency code of the form's payment settings
     */
    public function format(array $field, $value, string $currency = ''): PdfRenderField
    {
        $fieldId = (int) ($field['id'] ?? 0);
        $type    = strtolower((string) ($field['type'] ?? ''));
        $label   = (string) ($field['label'] ?? '');
        $text    = $this->toText($value);

        $dataUri = $type === self::SIGNATURE_TYPE ? $this->imageResolver->dataUriIn($text) : null;
        // Only a signature is an image: a data URI typed into another field stays the text it
        // is. A signature that cannot be embedded is left out; its base64 is never printed.
        if ($dataUri !== null) {
            return new PdfRenderField($fieldId, $type, $label, [], $this->imageResolver->resolve($dataUri));
        }

        return new PdfRenderField($fieldId, $type, $label, $this->lines($type, $field, $value, $text, $currency));
    }

    /**
     * @param array<string, mixed> $field
     * @param mixed                $value
     * @return string[]
     */
    private function lines(string $type, array $field, $value, string $text, string $currency): array
    {
        if (trim($text) === '') {
            return [];
        }

        if (in_array($type, self::MULTIPLE_CHOICE_TYPES, true)) {
            return $this->optionLabels($field, array_map('trim', explode(',', $text)));
        }

        if (in_array($type, self::SINGLE_CHOICE_TYPES, true)) {
            return $this->optionLabels($field, [trim($text)]);
        }

        switch ($type) {
            case UploadedFileStoredValue::FIELD_TYPE:
                return $this->fileNames($value, $text);
            case 'product':
                $summary = (new ProductSubmissionSnapshotHelper())->toDisplaySummary($value);

                return $this->textLines($this->toText($summary));
            case 'total':
                return [trim($text . ' ' . strtoupper($currency))];
            case 'rating':
                return [$this->rating($field, $text)];
            default:
                return $this->textLines($text);
        }
    }

    /**
     * @param array<string, mixed> $field
     * @param string[]             $storedValues
     * @return string[]
     */
    private function optionLabels(array $field, array $storedValues): array
    {
        $labels  = [];
        $options = isset($field['fieldOptions']) && is_array($field['fieldOptions']) ? $field['fieldOptions'] : [];
        foreach ($options as $option) {
            if (is_array($option) && isset($option['value'])) {
                $labels[(string) $option['value']] = (string) ($option['label'] ?? $option['value']);
            }
        }

        $lines = [];
        foreach ($storedValues as $storedValue) {
            if ($storedValue !== '') {
                $lines[] = $labels[$storedValue] ?? $storedValue;
            }
        }

        return $lines;
    }

    /**
     * @param mixed $value
     * @return string[]
     */
    private function fileNames($value, string $text): array
    {
        $names = [];
        foreach (UploadedFileStoredValue::extract($value) as $file) {
            $name = trim((string) $file['name']);
            $names[] = $name !== '' ? $name : wp_basename((string) $file['url']);
        }

        return $names !== [] ? $names : $this->textLines($text);
    }

    /**
     * @param array<string, mixed> $field
     */
    private function rating(array $field, string $text): string
    {
        $options = $field['fieldOptions'] ?? [];
        $maximum = is_array($options) ? count($options) : 0;

        return $maximum > 0 && is_numeric($text) ? $text . ' / ' . $maximum : $text;
    }

    /**
     * @return string[]
     */
    private function textLines(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text));

        return is_array($lines) ? $lines : [$text];
    }

    /**
     * @param mixed $value
     */
    private function toText($value): string
    {
        if (is_array($value)) {
            $parts = [];
            foreach ($value as $item) {
                $part = $this->toText($item);
                if ($part !== '') {
                    $parts[] = $part;
                }
            }

            return implode("\n", $parts);
        }

        if (is_bool($value)) {
            return $value ? '1' : '';
        }

        return is_scalar($value) ? (string) $value : '';
    }
}
