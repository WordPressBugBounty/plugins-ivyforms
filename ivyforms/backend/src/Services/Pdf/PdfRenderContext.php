<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

/**
 * Everything a template needs to draw one document. Values are plain text and local image
 * references; the template escapes them. Immutable: a filter on ivyforms/pdf/render_context
 * returns a changed copy from one of the with*() methods.
 */
final class PdfRenderContext
{
    private int $formId;

    private string $formName;

    private int $entryId;

    private string $entryDate;

    /** @var PdfRenderField[] */
    private array $fields;

    /** @var array{header: string, body: string, footer: string} */
    private array $texts;

    /** @var array<string, string|null> */
    private array $business;

    /** @var array<string, string|int> */
    private array $appearance;

    /** @var array<string, mixed>|null */
    private ?array $payment;

    private PdfPlaceholderData $placeholders;

    /** @var PdfRenderField[] */
    private array $allFields = [];

    /** @var array<string, mixed> */
    private array $templateSettings = [];

    private string $currency = '';

    /**
     * @param array{id: int, name: string}                         $form
     * @param array{id: int, date: string}                         $entry      id 0 is a sample document
     * @param PdfRenderField[]                                     $fields
     * @param array{header: string, body: string, footer: string} $texts
     * @param array<string, string|null>                           $business   name, address, email, phone,
     *                                                                         website, taxId, logo
     * @param array<string, string|int>                            $appearance
     * @param array<string, mixed>|null                            $payment
     */
    public function __construct(
        array $form,
        array $entry,
        array $fields,
        array $texts,
        array $business,
        array $appearance,
        ?array $payment,
        PdfPlaceholderData $placeholders
    ) {
        $this->formId       = $form['id'];
        $this->formName     = $form['name'];
        $this->entryId      = $entry['id'];
        $this->entryDate    = $entry['date'];
        $this->fields       = $fields;
        $this->texts        = $texts;
        $this->business     = $business;
        $this->appearance   = $appearance;
        $this->payment      = $payment;
        $this->placeholders = $placeholders;
    }

    public function getFormId(): int
    {
        return $this->formId;
    }

    public function getFormName(): string
    {
        return $this->formName;
    }

    public function getEntryId(): int
    {
        return $this->entryId;
    }

    /**
     * A document drawn from made-up values, for a form that has no entry yet.
     */
    public function isSample(): bool
    {
        return $this->entryId === 0;
    }

    /**
     * The submission date and time in the site's format and timezone.
     */
    public function getEntryDate(): string
    {
        return $this->entryDate;
    }

    /**
     * @return PdfRenderField[] Already filtered and ordered for this document
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    public function getHeaderText(): string
    {
        return $this->texts['header'];
    }

    public function getBodyText(): string
    {
        return $this->texts['body'];
    }

    public function getFooterText(): string
    {
        return $this->texts['footer'];
    }

    /**
     * @return array<string, string|null>
     */
    public function getBusiness(): array
    {
        return $this->business;
    }

    /**
     * The business logo as a local file inside uploads; null when there is none.
     */
    public function getLogo(): ?string
    {
        return $this->business['logo'] ?? null;
    }

    /**
     * @return array<string, string|int>
     */
    public function getAppearance(): array
    {
        return $this->appearance;
    }

    /**
     * @return array<string, mixed>|null The entry's payment; null when it has none
     */
    public function getPayment(): ?array
    {
        return $this->payment;
    }

    public function getPlaceholders(): PdfPlaceholderData
    {
        return $this->placeholders;
    }

    /**
     * Every field of the form that can print, in form order, whatever the document's own
     * selection: what a template reads when one of its settings points at a field.
     *
     * @return PdfRenderField[]
     */
    public function getAllFields(): array
    {
        return $this->allFields;
    }

    public function findField(int $fieldId): ?PdfRenderField
    {
        foreach ($this->allFields as $field) {
            if ($field->getId() === $fieldId) {
                return $field;
            }
        }

        return null;
    }

    /**
     * The document's settings for the template that renders it, keyed as in its schema.
     * A key the document never stored is absent: the template applies its own default.
     *
     * @return array<string, mixed>
     */
    public function getTemplateSettings(): array
    {
        return $this->templateSettings;
    }

    /**
     * @param array<int, mixed> $fields
     */
    public function withAllFields(array $fields): self
    {
        $copy = clone $this;
        $copy->allFields = array_values(array_filter(
            $fields,
            static fn($field): bool => $field instanceof PdfRenderField
        ));

        return $copy;
    }

    /**
     * @param array<string, mixed> $templateSettings
     */
    public function withTemplateSettings(array $templateSettings): self
    {
        $copy = clone $this;
        $copy->templateSettings = $templateSettings;

        return $copy;
    }

    /**
     * The currency code of the form's payment settings; empty when the context was built without it.
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function withCurrency(string $currency): self
    {
        $copy = clone $this;
        $copy->currency = strtoupper(trim($currency));

        return $copy;
    }

    /**
     * @param PdfRenderField[] $fields
     */
    public function withFields(array $fields): self
    {
        $copy = clone $this;
        $copy->fields = array_values(array_filter(
            $fields,
            static fn($field): bool => $field instanceof PdfRenderField
        ));

        return $copy;
    }

    /**
     * @param array{header?: string, body?: string, footer?: string} $texts
     */
    public function withTexts(array $texts): self
    {
        $copy = clone $this;
        foreach (['header', 'body', 'footer'] as $key) {
            if (isset($texts[$key])) {
                $copy->texts[$key] = (string) $texts[$key];
            }
        }

        return $copy;
    }
}
