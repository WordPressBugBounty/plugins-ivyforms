<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

/**
 * Configuration of one PDF document: which template, what it says and which settings it
 * overrides. Lite renders {@see PdfDocumentConfig::defaults()}; an add-on that stores a
 * document per form builds one with {@see PdfDocumentConfig::fromArray()} and returns it
 * from the ivyforms/pdf/document_config filter.
 *
 * Null in the appearance and in the footer text means "use the global PDF setting".
 */
final class PdfDocumentConfig
{
    public const DEFAULT_TEMPLATE = 'standard';

    public const APPEARANCE_KEYS = [
        'paperSize',
        'orientation',
        'fontFamily',
        'fontSize',
        'textColor',
        'headingColor',
        'accentColor',
        'direction',
    ];

    private string $templateSlug;

    private string $filename;

    private string $headerText;

    private string $bodyText;

    private ?string $footerText;

    /** @var array<string, string|int|null> */
    private array $appearance;

    /** @var int[] */
    private array $fieldOrder;

    /** @var int[] */
    private array $excludedFieldIds;

    private bool $showEmptyFields;

    /** @var array<string, array<string, mixed>> */
    private array $templateSettings;

    /**
     * @param array<string, mixed> $data The stored shape, see fromArray()
     */
    private function __construct(array $data)
    {
        $settings   = self::arrayValue($data, 'settings');
        $content    = self::arrayValue($settings, 'content');
        $fields     = self::arrayValue($settings, 'fields');
        $appearance = self::arrayValue($settings, 'appearance');

        $templateSlug = sanitize_key((string) ($data['templateSlug'] ?? ''));

        $this->templateSlug     = $templateSlug !== '' ? $templateSlug : self::DEFAULT_TEMPLATE;
        $this->filename         = self::stringValue($data['filename'] ?? '');
        $this->headerText       = self::stringValue($content['headerText'] ?? '');
        $this->bodyText         = self::stringValue($content['bodyText'] ?? '');
        $this->footerText       = isset($content['footerText']) ? self::stringValue($content['footerText']) : null;
        $this->fieldOrder       = self::idList($fields['order'] ?? []);
        $this->excludedFieldIds = self::idList($fields['excluded'] ?? []);
        $this->showEmptyFields  = !empty($fields['showEmpty']);
        $this->templateSettings = [];
        $this->appearance       = [];

        foreach (self::APPEARANCE_KEYS as $key) {
            $value = $appearance[$key] ?? null;
            $this->appearance[$key] = is_string($value) || is_int($value) ? $value : null;
        }

        foreach (self::arrayValue($settings, 'template') as $slug => $templateSettings) {
            if (is_array($templateSettings)) {
                $this->templateSettings[sanitize_key((string) $slug)] = $templateSettings;
            }
        }
    }

    /**
     * The document Lite renders when no add-on supplies one: the Standard template, every
     * field in form order, everything else inherited from the global PDF settings.
     */
    public static function defaults(): self
    {
        return new self([]);
    }

    /**
     * @param array<string, mixed> $data {templateSlug, filename, settings: {content: {headerText,
     *                                   bodyText, footerText}, appearance: {...}, fields: {order,
     *                                   excluded, showEmpty}, template: {<slug>: {...}}}}.
     *                                   Missing and malformed parts fall back to the defaults.
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function getTemplateSlug(): string
    {
        return $this->templateSlug;
    }

    /**
     * The filename pattern of this document; empty means the global pattern.
     */
    public function getFilename(): string
    {
        return $this->filename;
    }

    public function getHeaderText(): string
    {
        return $this->headerText;
    }

    public function getBodyText(): string
    {
        return $this->bodyText;
    }

    public function getFooterText(): ?string
    {
        return $this->footerText;
    }

    /**
     * @return array<string, string|int|null> Every APPEARANCE_KEYS key; null inherits
     */
    public function getAppearance(): array
    {
        return $this->appearance;
    }

    /**
     * @return int[] Field ids in the order they are printed; fields not listed follow in form order
     */
    public function getFieldOrder(): array
    {
        return $this->fieldOrder;
    }

    /**
     * @return int[]
     */
    public function getExcludedFieldIds(): array
    {
        return $this->excludedFieldIds;
    }

    public function isShowEmptyFields(): bool
    {
        return $this->showEmptyFields;
    }

    /**
     * @return array<string, mixed> The settings entered for one template; empty when none
     */
    public function getTemplateSettings(string $templateSlug): array
    {
        return $this->templateSettings[$templateSlug] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'templateSlug' => $this->templateSlug,
            'filename'     => $this->filename,
            'settings'     => [
                'content'    => [
                    'headerText' => $this->headerText,
                    'bodyText'   => $this->bodyText,
                    'footerText' => $this->footerText,
                ],
                'appearance' => $this->appearance,
                'fields'     => [
                    'order'     => $this->fieldOrder,
                    'excluded'  => $this->excludedFieldIds,
                    'showEmpty' => $this->showEmptyFields,
                ],
                'template'   => $this->templateSettings,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function arrayValue(array $data, string $key): array
    {
        return isset($data[$key]) && is_array($data[$key]) ? $data[$key] : [];
    }

    /**
     * @param mixed $value
     */
    private static function stringValue($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param mixed $value
     * @return int[]
     */
    private static function idList($value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $id) {
            if (is_numeric($id) && (int) $id > 0) {
                $ids[(int) $id] = (int) $id;
            }
        }

        return array_values($ids);
    }
}
