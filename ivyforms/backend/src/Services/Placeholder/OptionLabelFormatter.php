<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Placeholder;

/**
 * Turns the submitted value of a choice field into the option labels the entry screen shows.
 *
 * Option values can be prices that a Calculated field reads as numbers, so the stored value stays
 * as it is and only the placeholder text shows the label.
 */
final class OptionLabelFormatter
{
    /**
     * Field types whose submitted value is one or more option values.
     */
    public const OPTION_TYPES = ['radio', 'checkbox', 'select', 'multi-select'];

    private const MULTIPLE_CHOICE_TYPES = ['checkbox', 'multi-select'];

    /**
     * Option label per option value. Two options can share a value (the same price); the first one
     * by position wins, as on the entry screen.
     *
     * @param iterable<object> $options Field options ordered by position.
     * @return array<string, string>
     */
    public static function labelsByValue(iterable $options): array
    {
        $labels = [];
        foreach ($options as $option) {
            if (!method_exists($option, 'getValue') || !method_exists($option, 'getLabel')) {
                continue;
            }

            $value = (string) $option->getValue();
            $label = (string) $option->getLabel();
            if ($label !== '' && !array_key_exists($value, $labels)) {
                $labels[$value] = $label;
            }
        }

        return $labels;
    }

    /**
     * @param mixed $value Submitted value: one option value, or a list of them for Checkbox and Multi-select.
     * @param array<string, string> $labelsByValue
     * @return mixed The labels, or the value unchanged when none of it is a known option value.
     */
    public static function format($value, string $fieldType, array $labelsByValue)
    {
        if ($labelsByValue === [] || !in_array($fieldType, self::OPTION_TYPES, true)) {
            return $value;
        }

        if (in_array($fieldType, self::MULTIPLE_CHOICE_TYPES, true)) {
            return self::formatMultiple($value, $labelsByValue);
        }

        return is_scalar($value) ? ($labelsByValue[(string) $value] ?? $value) : $value;
    }

    /**
     * Checkbox labels are joined with ", " like the stored entry, so labels with spaces stay apart.
     *
     * @param mixed $value
     * @param array<string, string> $labelsByValue
     * @return mixed
     */
    private static function formatMultiple($value, array $labelsByValue)
    {
        $selected = self::selectedValues($value, $labelsByValue);
        if ($selected === null) {
            return $value;
        }

        $labels = array_map(
            static fn(string $optionValue): string => $labelsByValue[$optionValue] ?? $optionValue,
            $selected
        );

        return implode(', ', $labels);
    }

    /**
     * @param mixed $value A list of option values, or the stored "value, value" text.
     * @param array<string, string> $labelsByValue
     * @return list<string>|null Null when the value is not a list of option values.
     */
    private static function selectedValues($value, array $labelsByValue): ?array
    {
        if (is_string($value)) {
            $value = array_key_exists($value, $labelsByValue) ? [$value] : explode(',', $value);
        }

        if (!is_array($value)) {
            return null;
        }

        $selected = [];
        foreach ($value as $item) {
            if (!is_scalar($item)) {
                return null;
            }

            $item = trim((string) $item);
            if ($item !== '') {
                $selected[] = $item;
            }
        }

        $hasKnownOption = array_intersect($selected, array_keys($labelsByValue)) !== [];

        return $hasKnownOption ? $selected : null;
    }
}
