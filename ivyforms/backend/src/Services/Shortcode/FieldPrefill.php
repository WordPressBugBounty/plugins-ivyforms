<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Shortcode;

/**
 * Applies one prefill value to a public field payload for a single render.
 *
 * Shared by the shortcode prefill (IVY-1555) and the URL placeholder prefill (IVY-1556).
 * Text-like fields take the value as their default. Choice fields change only when every
 * token matches an option value or label exactly. Anything else keeps the stored default,
 * and field types not listed here are left alone.
 */
final class FieldPrefill
{
    /**
     * Field types that take the value as their default.
     *
     * @var string[]
     */
    private const SCALAR_TYPES = [
        'text',
        'email',
        'textarea',
        'phone',
        'website',
        'number',
        'slider',
        'date',
        'time',
    ];

    /**
     * Scalar types that accept only a plain decimal.
     *
     * @var string[]
     */
    private const NUMERIC_TYPES = [
        'number',
        'slider',
    ];

    /**
     * Field types whose options are preselected.
     *
     * @var string[]
     */
    private const CHOICE_TYPES = [
        'radio',
        'checkbox',
        'select',
        'multi-select',
        'rating',
    ];

    /**
     * Choice types that take a comma-separated list.
     *
     * @var string[]
     */
    private const MULTI_CHOICE_TYPES = [
        'checkbox',
        'multi-select',
    ];

    /**
     * Every field type a prefill value can change.
     *
     * @return string[]
     */
    public static function supportedTypes(): array
    {
        return array_merge(self::SCALAR_TYPES, self::CHOICE_TYPES);
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    public static function apply(array $field, string $value): array
    {
        if ($value === '') {
            return $field;
        }

        $type = isset($field['type']) ? (string) $field['type'] : '';
        if (in_array($type, self::CHOICE_TYPES, true)) {
            return self::applyChoice($field, $value, $type);
        }

        if (!in_array($type, self::SCALAR_TYPES, true)) {
            return $field;
        }

        if (in_array($type, self::NUMERIC_TYPES, true) && !self::isDecimal($value)) {
            return $field;
        }

        $field['defaultValue'] = $value;

        return $field;
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    private static function applyChoice(array $field, string $raw, string $type): array
    {
        $options = $field['fieldOptions'] ?? null;
        if (!is_array($options) || $options === []) {
            return $field;
        }

        $tokens = self::tokensFor($raw, $type);
        if ($tokens === []) {
            return $field;
        }

        $matched = [];
        foreach ($tokens as $token) {
            $index = self::findOptionIndex($options, $token);
            if ($index === null) {
                return $field;
            }
            $matched[$index] = true;
        }

        foreach ($options as $index => $option) {
            if (!is_array($option)) {
                return $field;
            }
            $options[$index]['isDefault'] = isset($matched[$index]);
        }

        // The checkbox field adds its field-level default to the flagged options, which would
        // tick a configured choice next to the prefilled ones.
        if ($type === 'checkbox') {
            $field['defaultValue'] = '';
        }

        $field['fieldOptions'] = $options;

        return $field;
    }

    /**
     * Plain decimal only: optional minus and a fractional part. Scientific
     * notation and other numeric spellings keep the stored default.
     */
    private static function isDecimal(string $value): bool
    {
        return preg_match('/^-?\d+(\.\d+)?$/', $value) === 1;
    }

    /**
     * One token for single-choice fields. A comma-separated list for multi-choice fields,
     * where an empty token (`A,` or `A,,B`) rejects the whole value.
     *
     * @return string[]
     */
    private static function tokensFor(string $raw, string $type): array
    {
        if (!in_array($type, self::MULTI_CHOICE_TYPES, true)) {
            return [$raw];
        }

        $tokens = array_map('trim', explode(',', $raw));
        if (in_array('', $tokens, true)) {
            return [];
        }

        return $tokens;
    }

    /**
     * Prefer an exact option value. Fall back to an exact label.
     *
     * @param array<int|string, mixed> $options
     * @return int|string|null
     */
    private static function findOptionIndex(array $options, string $token)
    {
        $labelIndex = null;
        foreach ($options as $index => $option) {
            if (!is_array($option)) {
                continue;
            }
            if ((string) ($option['value'] ?? '') === $token) {
                return $index;
            }
            if ($labelIndex === null && (string) ($option['label'] ?? '') === $token) {
                $labelIndex = $index;
            }
        }

        return $labelIndex;
    }
}
