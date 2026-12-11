<?php

namespace IvyForms\Services\Confirmation;

/**
 * Lets add-ons adjust the confirmation returned to the submitter.
 */
class ConfirmationPayloadFilter
{
    /**
     * @param array{message: string, result: array<string, mixed>|null} $confirmationPayload
     * @param int $formId
     * @param array<string, mixed> $submissionData
     * @param array<int, mixed> $formFields
     * @param int|null $entryId
     * @return array<string, mixed>
     */
    public static function apply(
        array $confirmationPayload,
        int $formId,
        array $submissionData,
        array $formFields,
        ?int $entryId
    ): array {
        /**
         * Filters the confirmation returned to the submitter.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - array{message: string, result: array<string, mixed>|null} $confirmationPayload
         * - int $formId
         * - array<string, mixed> $submissionData
         * - array<int, mixed> $formFields
         * - int|null $entryId
         */
        $filteredConfirmation = apply_filters(
            'ivyforms/form/confirmation_payload',
            $confirmationPayload,
            $formId,
            $submissionData,
            $formFields,
            $entryId
        );

        return is_array($filteredConfirmation) ? $filteredConfirmation : $confirmationPayload;
    }
}
