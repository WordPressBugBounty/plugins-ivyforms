<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Field;

use IvyForms\Common\Features\Features;
use IvyForms\ValueObjects\Field\DynamicChoicesSettings;

/**
 * Loads live choice lists from public post types and taxonomies.
 *
 * Ships behind the dynamic-choices release flag (IVY-1561). While it is off, forms keep
 * their stored options, submissions are not restricted to the live list and stored values
 * are shown as before. While it is on, {@see DynamicChoicesHooks} stores the chosen post or term
 * titles in the entry.
 */
class DynamicChoicesService
{
    public const FLAG = 'dynamic-choices';

    /**
     * @var array<int, string>
     */
    private const CHOICE_FIELD_TYPES = ['select', 'multi-select', 'checkbox'];

    private DynamicChoicesCatalog $catalog;
    private DynamicChoicesSubmissionFilter $submissionFilter;

    public function __construct(DynamicChoicesCatalog $catalog, DynamicChoicesSubmissionFilter $submissionFilter)
    {
        $this->catalog = $catalog;
        $this->submissionFilter = $submissionFilter;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function listPostTypes(): array
    {
        return $this->catalog->listPostTypes();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function listTaxonomies(): array
    {
        return $this->catalog->listTaxonomies();
    }

    /**
     * @return array<int, array{id: int, label: string, value: string, isDefault: bool, position: int}>
     */
    public function getChoices(string $source, string $target): array
    {
        return $this->catalog->getChoices($source, $target);
    }

    /**
     * Replace stored options with the live list when dynamic choices are active.
     *
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public function applyLiveChoices(array $field): array
    {
        if (!Features::enabled(self::FLAG)) {
            return $field;
        }

        $settings = DynamicChoicesSettings::fromFieldData($field);
        $type = isset($field['type']) ? (string) $field['type'] : '';
        if (!in_array($type, self::CHOICE_FIELD_TYPES, true) || !$settings->isActive()) {
            return $field;
        }

        $field['fieldOptions'] = $this->getChoices($settings->getSource(), $settings->getTarget());

        return $field;
    }

    /**
     * @param array<int, object> $formFields
     * @param array<int|string, mixed> $submissionData
     * @return array<int|string, mixed>
     */
    public function restrictSubmissionData(array $formFields, array $submissionData): array
    {
        if (!Features::enabled(self::FLAG)) {
            return $submissionData;
        }

        return $this->submissionFilter->restrictSubmissionData($formFields, $submissionData);
    }

    /**
     * @param object $field
     * @param mixed $value
     * @return mixed
     */
    public function formatValueForDisplay($field, $value)
    {
        if (!Features::enabled(self::FLAG)) {
            return $value;
        }

        return $this->submissionFilter->formatValueForDisplay($field, $value);
    }
}
