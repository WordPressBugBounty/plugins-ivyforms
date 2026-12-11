<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Helpers\FieldHelper;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Field\FieldService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Payment\PaymentManager;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Gathers an entry, its form and the settings into the PdfRenderContext a template draws.
 */
class PdfRenderContextBuilder
{
    /** The parent row already holds the joined value of these; their sub-fields are not repeated. */
    private const COMPOUND_TYPES = ['name', 'address'];

    /** Layout fields, and a password, whose stored hash must never be printed. */
    private const VALUELESS_TYPES = ['html', 'section', 'page', 'payment-method', 'password'];

    private EntryService $entryService;

    private FormService $formService;

    private FieldService $fieldService;

    private PaymentManager $paymentManager;

    private PdfSettingsService $settingsService;

    private PdfFieldValueFormatter $valueFormatter;

    private PdfImageResolver $imageResolver;

    private PdfPlaceholderDataBuilder $placeholderDataBuilder;

    public function __construct(
        EntryService $entryService,
        FormService $formService,
        FieldService $fieldService,
        PaymentManager $paymentManager,
        PdfSettingsService $settingsService,
        PdfFieldValueFormatter $valueFormatter,
        PdfImageResolver $imageResolver,
        PdfPlaceholderDataBuilder $placeholderDataBuilder
    ) {
        $this->entryService           = $entryService;
        $this->formService            = $formService;
        $this->fieldService           = $fieldService;
        $this->paymentManager         = $paymentManager;
        $this->settingsService        = $settingsService;
        $this->valueFormatter         = $valueFormatter;
        $this->imageResolver          = $imageResolver;
        $this->placeholderDataBuilder = $placeholderDataBuilder;
    }

    /**
     * @param array<string, mixed> $templateAppearance The template's default appearance
     *
     * @throws NotFoundException When the entry or its form does not exist
     */
    public function build(int $entryId, PdfDocumentConfig $config, array $templateAppearance = []): PdfRenderContext
    {
        /** @var Entry $entry */
        $entry        = $this->entryService->getEntryManager()->getEntry($entryId);
        $form         = $this->formService->getFormById($entry->getFormId());
        $storedValues = $this->storedValues($entry);
        $payment      = $this->paymentManager->getEntryPaymentDetails($entry->getId());
        $currency     = self::entryCurrency($payment, $form->getPaymentSettings()->getCurrency());

        $fields = [];
        foreach ($this->printableFields($form->getId()) as $field) {
            $value = $this->fieldValue($field, $storedValues);
            // A tag of a name or an address resolves to the same joined value the row prints.
            $storedValues[(int) $field['id']] = $value;
            $fields[] = $this->valueFormatter->format($field, $value, $currency);
        }

        return $this->context(
            ['id' => $form->getId(), 'name' => $form->getName()],
            ['id' => $entry->getId(), 'date' => (string) mysql2date($this->dateTimeFormat(), $entry->getDateCreated())],
            $fields,
            $config,
            $templateAppearance,
            $payment,
            $this->placeholderDataBuilder->forEntry($entry, $form->getName(), $storedValues)
        )->withCurrency($currency);
    }

    /**
     * What the entry was charged in: the form's currency may have changed since, so it only
     * stands in for an entry without a payment. A payment without a currency prints none.
     *
     * @param array<string, mixed>|null $payment
     */
    public static function entryCurrency(?array $payment, string $formCurrency): string
    {
        return $payment === null ? $formCurrency : trim((string) ($payment['currency'] ?? ''));
    }

    /**
     * The document with made-up values, for a preview of a form that has no entry yet.
     *
     * @param array<string, mixed> $templateAppearance
     *
     * @throws NotFoundException When the form does not exist
     */
    public function buildSample(
        int $formId,
        PdfDocumentConfig $config,
        array $templateAppearance = []
    ): PdfRenderContext {
        $form     = $this->formService->getFormById($formId);
        $currency = $form->getPaymentSettings()->getCurrency();
        $date     = (string) wp_date($this->dateTimeFormat());

        $fields = [];
        foreach ($this->printableFields($form->getId()) as $field) {
            $fields[] = $this->valueFormatter->format($field, $this->sampleValue($field), $currency);
        }

        return $this->context(
            ['id' => $form->getId(), 'name' => $form->getName()],
            ['id' => 0, 'date' => $date],
            $fields,
            $config,
            $templateAppearance,
            null,
            $this->placeholderDataBuilder->forSample($form->getId(), $form->getName(), $date)
        )->withCurrency($currency);
    }

    /**
     * The fields a document of this form can print, in form order: what a field picker offers.
     *
     * @return array<int, array{id: int, type: string, label: string}>
     */
    public function fieldList(int $formId): array
    {
        $list = [];
        foreach ($this->printableFields($formId) as $field) {
            $list[] = [
                'id'    => (int) $field['id'],
                'type'  => (string) ($field['type'] ?? ''),
                'label' => (string) ($field['label'] ?? ''),
            ];
        }

        return $list;
    }

    /**
     * @param array{id: int, name: string} $form
     * @param array{id: int, date: string} $entry
     * @param PdfRenderField[]             $fields
     * @param array<string, mixed>         $templateAppearance
     * @param array<string, mixed>|null    $payment
     */
    private function context(
        array $form,
        array $entry,
        array $fields,
        PdfDocumentConfig $config,
        array $templateAppearance,
        ?array $payment,
        PdfPlaceholderData $placeholders
    ): PdfRenderContext {
        $header   = trim($placeholders->toSingleLine($config->getHeaderText()));
        $business = $this->settingsService->getBusiness();

        $context = new PdfRenderContext(
            $form,
            $entry,
            PdfFieldSelection::apply($fields, $config),
            [
                'header' => $header !== '' ? $header : $form['name'],
                'body'   => trim($placeholders->toText($config->getBodyText())),
                'footer' => trim($placeholders->toText($this->settingsService->resolveFooterText($config))),
            ],
            [
                'name'    => $business['name'],
                'address' => $business['address'],
                'email'   => $business['email'],
                'phone'   => $business['phone'],
                'website' => $business['website'],
                'taxId'   => $business['taxId'],
                'logo'    => $this->imageResolver->resolveAttachment($business['logoId']),
            ],
            $this->settingsService->resolveAppearance($config, $templateAppearance),
            $payment,
            $placeholders
        );

        return $context
            ->withAllFields($fields)
            ->withTemplateSettings($config->getTemplateSettings($config->getTemplateSlug()));
    }

    /**
     * The entry's values per field id, formatted as the entry screen gets them.
     *
     * @return array<int, mixed>
     */
    private function storedValues(Entry $entry): array
    {
        $entryFields = $this->entryService->getEntryFieldManager()->getEntryFields([$entry->toArray()]);

        $storedValues = [];
        foreach ($entryFields as $entryField) {
            if (is_array($entryField) && isset($entryField['fieldId'])) {
                $storedValues[(int) $entryField['fieldId']] = $entryField['fieldValue'] ?? '';
            }
        }

        return $storedValues;
    }

    /**
     * A name or an address normally stores its joined value on the parent. An entry that
     * only has the parts (an import, an API submission) gets them joined here.
     *
     * @param array<string, mixed> $field
     * @param array<int, mixed>    $storedValues
     * @return mixed
     */
    private function fieldValue(array $field, array $storedValues)
    {
        $value = $storedValues[(int) $field['id']] ?? '';
        $parts = $field['subFieldIds'] ?? [];
        if ($parts === [] || (is_string($value) && trim($value) !== '') || !is_string($value)) {
            return $value;
        }

        $partValues = [];
        foreach ($parts as $partId) {
            $partValue = $storedValues[$partId] ?? '';
            if (is_scalar($partValue) && trim((string) $partValue) !== '') {
                $partValues[] = trim((string) $partValue);
            }
        }

        return implode($field['type'] === 'name' ? ' ' : ', ', $partValues);
    }

    /**
     * The form's fields that can hold a value, in form order. Fields inside a container
     * (a section) follow it; sub-fields of a name or an address are part of their parent, which
     * carries their ids in subFieldIds.
     *
     * @return array<int, array<string, mixed>>
     */
    private function printableFields(int $formId): array
    {
        $topLevel = [];
        $children = [];
        foreach ($this->fieldService->getAllFieldsWithOptions($formId) as $field) {
            $parentId = (int) ($field['parentId'] ?? 0);
            if ($parentId === 0) {
                $topLevel[] = $field;
                continue;
            }

            $children[$parentId][] = $field;
        }

        $printable = [];
        foreach ($this->inFormOrder($topLevel) as $field) {
            $fieldChildren = $this->inFormOrder($children[(int) $field['id']] ?? []);
            if (in_array($field['type'] ?? '', self::COMPOUND_TYPES, true)) {
                $printable[] = $this->withSubFieldIds($field, $children);
                continue;
            }

            if ($this->holdsValue($field)) {
                $printable[] = $field;
            }

            foreach ($fieldChildren as $child) {
                if ($this->holdsValue($child)) {
                    $printable[] = $this->withSubFieldIds($child, $children);
                }
            }
        }

        return $printable;
    }

    /**
     * A name or an address gets the ids of its parts, at the top level and inside a section.
     *
     * @param array<string, mixed>                         $field
     * @param array<int, array<int, array<string, mixed>>> $children Fields per parent id
     * @return array<string, mixed>
     */
    private function withSubFieldIds(array $field, array $children): array
    {
        if (in_array($field['type'] ?? '', self::COMPOUND_TYPES, true)) {
            $field['subFieldIds'] = array_map(
                static fn(array $part): int => (int) $part['id'],
                $this->inFormOrder($children[(int) $field['id']] ?? [])
            );
        }

        return $field;
    }

    /**
     * @param array<int, array<string, mixed>> $fields
     * @return array<int, array<string, mixed>>
     */
    private function inFormOrder(array $fields): array
    {
        usort($fields, static function (array $first, array $second): int {
            return [(int) ($first['position'] ?? 0), (int) ($first['id'] ?? 0)]
                <=> [(int) ($second['position'] ?? 0), (int) ($second['id'] ?? 0)];
        });

        return $fields;
    }

    /**
     * @param array<string, mixed> $field
     */
    private function holdsValue(array $field): bool
    {
        $type = (string) ($field['type'] ?? '');

        return !FieldHelper::isSecurityField($type) && !in_array($type, self::VALUELESS_TYPES, true);
    }

    /**
     * @param array<string, mixed> $field
     */
    private function sampleValue(array $field): string
    {
        $options = isset($field['fieldOptions']) && is_array($field['fieldOptions']) ? $field['fieldOptions'] : [];
        $type    = (string) ($field['type'] ?? '');

        if ($type === 'rating') {
            return (string) max(1, count($options) - 1);
        }

        if ($options !== [] && isset($options[0]['value'])) {
            return (string) $options[0]['value'];
        }

        $strings = BackendStrings::getPdfStrings();
        $samples = [
            'name'        => $strings['sample_name'],
            'email'       => 'name@example.com',
            'phone'       => '+1 555 0100',
            'website'     => 'https://example.com',
            'number'      => '42',
            'slider'      => '42',
            'quantity'    => '2',
            'total'       => '100.00',
            'date'        => (string) wp_date((string) get_option('date_format', 'F j, Y')),
            'time'        => (string) wp_date((string) get_option('time_format', 'H:i')),
            'textarea'    => $strings['sample_paragraph'],
            'file-upload' => 'document.pdf',
        ];

        return $samples[$type] ?? $strings['sample_text'];
    }

    private function dateTimeFormat(): string
    {
        $format = trim(get_option('date_format', '') . ' ' . get_option('time_format', ''));

        return $format !== '' ? $format : 'F j, Y H:i';
    }
}
