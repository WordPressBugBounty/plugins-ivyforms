<?php

namespace IvyForms\Services\SmartLogic;

/**
 * Lets add-ons resolve one smart-logic rule before the default field comparison.
 *
 * Confirmations and notifications share this gate. A boolean replaces the
 * comparison. Null keeps today's field lookup.
 */
class SmartLogicRuleFilter
{
    /**
     * @param array<string, mixed> $rule
     * @param array<string, mixed> $submissionData
     * @param array<int|string, mixed> $formFields
     */
    public static function filter(array $rule, array $submissionData, array $formFields): ?bool
    {
        /**
         * Resolve a smart-logic rule without treating it as a submitted field.
         *
         * @since 1.4
         *
         * Arguments:
         * - null|bool $handled Null asks for the default comparison. A bool replaces it.
         * - array<string, mixed> $rule Rule with field, operator, and value.
         * - array<string, mixed> $submissionData Submitted values keyed by field.
         * - array<int|string, mixed> $formFields Form fields available to the rule.
         *
         * Example usage:
         * add_filter('ivyforms/smart_logic/evaluate_rule', function ($handled, $rule) {
         *     return $handled;
         * }, 10, 2);
         */
        $handled = apply_filters(
            'ivyforms/smart_logic/evaluate_rule',
            null,
            $rule,
            $submissionData,
            $formFields
        );

        return is_bool($handled) ? $handled : null;
    }
}
