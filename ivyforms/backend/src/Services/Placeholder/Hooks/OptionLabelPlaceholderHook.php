<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Placeholder\Hooks;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Repository\FieldOptions\FieldOptionsRepositoryInterface;
use IvyForms\Services\Placeholder\OptionLabelFormatter;

/**
 * Shows option labels instead of stored option values for Radio, Checkbox, Dropdown and
 * Multi-select fields in placeholders ({{all_data}}, {{radio_1}}, ...), as the entry screen does.
 */
class OptionLabelPlaceholderHook
{
    private FieldOptionsRepositoryInterface $fieldOptionsRepository;

    /**
     * @var array<int, array<string, string>> Option labels by value, per field id.
     */
    private array $labelsByField = [];

    public function __construct(FieldOptionsRepositoryInterface $fieldOptionsRepository)
    {
        $this->fieldOptionsRepository = $fieldOptionsRepository;
    }

    public function register(): void
    {
        add_filter('ivyforms/placeholder/filter_field_value', [$this, 'showOptionLabels'], 10, 3);
    }

    /**
     * @param mixed $value
     * @param mixed $field
     * @param array<int, object> $formFields
     * @return mixed
     */
    public function showOptionLabels($value, $field, array $formFields = [])
    {
        $fieldType = $this->optionFieldType($field);
        if ($fieldType === null) {
            return $value;
        }

        $labels = $this->labelsFor((int) $field->getId(), $formFields);

        return OptionLabelFormatter::format($value, $fieldType, $labels);
    }

    /**
     * Repeater children are skipped: the repeater formats their grouped values itself.
     *
     * @param mixed $field
     */
    private function optionFieldType($field): ?string
    {
        if (!is_object($field) || !method_exists($field, 'getType') || !method_exists($field, 'getId')) {
            return null;
        }

        if (method_exists($field, 'getParentId') && $field->getParentId() !== null) {
            return null;
        }

        if ($this->hasDynamicChoices($field)) {
            return null;
        }

        $fieldType = (string) $field->getType();

        return in_array($fieldType, OptionLabelFormatter::OPTION_TYPES, true) ? $fieldType : null;
    }

    /**
     * Fields whose choices come from posts or terms are labelled where those choices are loaded,
     * not from the stored options.
     *
     * @param object $field
     */
    private function hasDynamicChoices($field): bool
    {
        if (!method_exists($field, 'getFieldGeneralSettings')) {
            return false;
        }

        $generalSettings = $field->getFieldGeneralSettings();
        if (!is_object($generalSettings) || !method_exists($generalSettings, 'toArray')) {
            return false;
        }

        $settings = $generalSettings->toArray();
        $source = is_array($settings) && isset($settings['dynamicChoicesSource'])
            ? (string) $settings['dynamicChoicesSource']
            : '';

        return $source !== '' && $source !== 'off';
    }

    /**
     * @param array<int, object> $formFields
     * @return array<string, string>
     */
    private function labelsFor(int $fieldId, array $formFields): array
    {
        if (!array_key_exists($fieldId, $this->labelsByField)) {
            $this->loadLabels($fieldId, $formFields);
        }

        return $this->labelsByField[$fieldId] ?? [];
    }

    /**
     * Loads the options of every choice field in the form with one query. If they cannot be read,
     * the placeholders keep the stored values.
     *
     * @param array<int, object> $formFields
     */
    private function loadLabels(int $fieldId, array $formFields): void
    {
        $fieldIds = [$fieldId];
        foreach ($formFields as $formField) {
            if ($this->optionFieldType($formField) !== null) {
                $fieldIds[] = (int) $formField->getId();
            }
        }

        try {
            $optionsByField = $this->fieldOptionsRepository->getByFieldIds($fieldIds);
        } catch (QueryExecutionException | ValidationException $e) {
            $optionsByField = [];
        }

        foreach (array_unique($fieldIds) as $optionFieldId) {
            $this->labelsByField[$optionFieldId] = OptionLabelFormatter::labelsByValue(
                $optionsByField[$optionFieldId] ?? []
            );
        }
    }
}
