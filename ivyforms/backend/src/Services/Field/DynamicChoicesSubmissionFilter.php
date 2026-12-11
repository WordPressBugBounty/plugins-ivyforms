<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Field;

use IvyForms\ValueObjects\Field\DynamicChoicesSettings;

/**
 * Keeps submitted dynamic-choice values inside the live option list.
 */
class DynamicChoicesSubmissionFilter
{
    /**
     * @var array<int, string>
     */
    private const CHOICE_FIELD_TYPES = ['select', 'multi-select', 'checkbox'];

    private DynamicChoicesCatalog $catalog;

    public function __construct(DynamicChoicesCatalog $catalog)
    {
        $this->catalog = $catalog;
    }

    /**
     * @param array<int, object> $formFields
     * @param array<int|string, mixed> $submissionData
     * @return array<int|string, mixed>
     */
    public function restrictSubmissionData(array $formFields, array $submissionData): array
    {
        foreach ($formFields as $field) {
            $key = $this->submissionKey($field, $submissionData);
            if ($key === null) {
                continue;
            }

            $submissionData[$key] = $this->restrictValue($field, $submissionData[$key]);
        }

        return $submissionData;
    }

    /**
     * @param object $field
     * @param mixed $value
     * @return mixed
     */
    public function formatValueForDisplay($field, $value)
    {
        $settings = $this->activeSettings($field);
        if ($settings === null) {
            return $value;
        }

        $labels = [];
        foreach ($this->catalog->getChoices($settings->getSource(), $settings->getTarget()) as $choice) {
            $labels[(string) $choice['value']] = (string) $choice['label'];
        }

        return $this->mapValueToLabels($value, $labels);
    }

    /**
     * @param object $field
     * @param array<int|string, mixed> $submissionData
     * @return int|string|null
     */
    private function submissionKey($field, array $submissionData)
    {
        if (!is_object($field) || !method_exists($field, 'getId')) {
            return null;
        }

        $fieldId = (int) $field->getId();
        if (array_key_exists($fieldId, $submissionData)) {
            return $fieldId;
        }

        $stringId = (string) $fieldId;
        if (array_key_exists($stringId, $submissionData)) {
            return $stringId;
        }

        return null;
    }

    /**
     * @param object $field
     * @param mixed $value
     * @return mixed
     */
    private function restrictValue($field, $value)
    {
        $settings = $this->activeSettings($field);
        if ($settings === null) {
            return $value;
        }

        $allowed = $this->allowedValues($settings);
        if (is_array($value)) {
            return $this->filterList($value, $allowed);
        }

        return $this->filterScalar((string) $field->getType(), trim((string) $value), $allowed);
    }

    /**
     * @return array<string, bool>
     */
    private function allowedValues(DynamicChoicesSettings $settings): array
    {
        $allowed = [];
        foreach ($this->catalog->getChoices($settings->getSource(), $settings->getTarget()) as $choice) {
            $allowed[(string) $choice['value']] = true;
        }

        return $allowed;
    }

    /**
     * @param array<int, mixed> $value
     * @param array<string, bool> $allowed
     * @return array<int, string>
     */
    private function filterList(array $value, array $allowed): array
    {
        $kept = [];
        foreach ($value as $item) {
            $itemValue = (string) $item;
            if (isset($allowed[$itemValue])) {
                $kept[] = $itemValue;
            }
        }

        return $kept;
    }

    /**
     * @param array<string, bool> $allowed
     * @return string
     */
    private function filterScalar(string $fieldType, string $value, array $allowed): string
    {
        if ($value === '') {
            return '';
        }

        if ($this->isMultipleValue($fieldType, $value)) {
            return implode(', ', $this->filterList(array_map('trim', explode(',', $value)), $allowed));
        }

        return isset($allowed[$value]) ? $value : '';
    }

    private function isMultipleValue(string $fieldType, string $value): bool
    {
        return strpos($value, ',') !== false
            && ($fieldType === 'checkbox' || $fieldType === 'multi-select');
    }

    /**
     * @param mixed $value
     * @param array<string, string> $labels
     * @return mixed
     */
    private function mapValueToLabels($value, array $labels)
    {
        if (is_array($value)) {
            return implode(', ', $this->labelsForList($value, $labels));
        }

        $stringValue = (string) $value;
        if (strpos($stringValue, ',') !== false) {
            return implode(', ', $this->labelsForList(array_map('trim', explode(',', $stringValue)), $labels));
        }

        return $this->labelForValue($stringValue, $labels);
    }

    /**
     * @param array<int, mixed> $values
     * @param array<string, string> $labels
     * @return array<int, string>
     */
    private function labelsForList(array $values, array $labels): array
    {
        $mapped = [];
        foreach ($values as $item) {
            if ($item === '' || $item === null) {
                continue;
            }
            $mapped[] = $this->labelForValue((string) $item, $labels);
        }

        return $mapped;
    }

    /**
     * @param array<string, string> $labels
     */
    private function labelForValue(string $value, array $labels): string
    {
        $key = trim($value);

        return $labels[$key] ?? $key;
    }

    /**
     * @param object $field
     */
    private function activeSettings($field): ?DynamicChoicesSettings
    {
        if (
            !is_object($field)
            || !method_exists($field, 'getType')
            || !method_exists($field, 'getFieldGeneralSettings')
        ) {
            return null;
        }

        if (!in_array((string) $field->getType(), self::CHOICE_FIELD_TYPES, true)) {
            return null;
        }

        $generalSettings = $field->getFieldGeneralSettings();
        if (!is_object($generalSettings) || !method_exists($generalSettings, 'toArray')) {
            return null;
        }

        $data = $generalSettings->toArray();
        if (!is_array($data)) {
            return null;
        }

        $settings = DynamicChoicesSettings::fromFieldData($data);

        return $settings->isActive() ? $settings : null;
    }
}
