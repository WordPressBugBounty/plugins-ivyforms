<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Common\Helpers\PartialLifecycleHelper;
use IvyForms\Entity\Form\Form;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Lets an add-on hold a public submission as a partial entry of its own lifecycle status. A held
 * submission is stored, and the later stages (payment, notifications, confirmations, the
 * after-submission hooks) wait until the add-on submits the entry.
 */
final class SubmissionHold
{
    public const SOURCE_FORM = 'form';
    public const SOURCE_PUBLIC_API = 'public_api';

    /**
     * Registered add-on lifecycle status to hold under, or null.
     *
     * @param array<string, mixed> $submissionData
     * @param array<int, mixed> $formFields
     */
    public static function lifecycleFor(
        int $formId,
        array $submissionData,
        array $formFields,
        Form $form,
        string $source
    ): ?string {
        if (!$form->isStoreEntries()) {
            return null;
        }

        /**
         * Hold a public submission as a partial entry instead of submitting it. Return a lifecycle
         * status registered through `ivyforms/entry/partial_lifecycle_statuses`; anything else
         * submits as usual. Forms that do not store entries are never held.
         *
         * @since 1.7.0
         *
         * @param string|null $lifecycleStatus Null submits as usual.
         * @param int $formId
         * @param array<string, mixed> $submissionData
         * @param array<int, mixed> $formFields
         * @param Form $form
         * @param string $source `form` or `public_api`
         */
        $lifecycleStatus = apply_filters(
            'ivyforms/form/hold_submission',
            null,
            $formId,
            $submissionData,
            $formFields,
            $form,
            $source
        );

        return is_string($lifecycleStatus)
            && array_key_exists($lifecycleStatus, PartialLifecycleHelper::addOnStatuses())
            ? $lifecycleStatus
            : null;
    }

    /**
     * Tells add-ons the submission was held. The entry is committed by then, so a listener that
     * throws is logged and the visitor still gets the held result: an error would invite a second
     * submit of an entry that is already stored.
     *
     * @param array<string, mixed> $context The submission context of FormSubmissionService.
     */
    public static function announce(array $context, int $entryId, string $lifecycleStatus): void
    {
        try {
            /**
             * After a submission was held as a partial entry by `ivyforms/form/hold_submission`.
             *
             * @since 1.7.0
             *
             * @param int $formId
             * @param array<string, mixed> $submissionData
             * @param array<int, mixed> $formFields
             * @param int $entryId The held entry.
             * @param Form $form
             * @param string|null $language Submission language, null for the default.
             * @param string $lifecycleStatus The status the submission was held under.
             */
            do_action(
                'ivyforms/form/submission_held',
                $context['formId'],
                $context['submissionData'],
                $context['formFields'],
                $entryId,
                $context['form'],
                $context['language'],
                $lifecycleStatus
            );
        } catch (\Throwable $exception) {
            self::logListenerFailure('submission_held', $entryId, $exception);
        }
    }

    private static function logListenerFailure(string $hook, int $entryId, \Throwable $exception): void
    {
        error_log(sprintf(
            'IvyForms: a %s listener failed for held entry %d: %s: %s',
            $hook,
            $entryId,
            get_class($exception),
            $exception->getMessage()
        ));
    }

    /**
     * What the visitor sees after a held submission, before sanitizing.
     *
     * @param array<string, mixed> $submissionData
     * @param array<int, mixed> $formFields
     *
     * @return array{message: string, result: array<string, mixed>}
     */
    public static function confirmationPayload(
        int $formId,
        array $submissionData,
        array $formFields,
        int $entryId,
        string $lifecycleStatus
    ): array {
        $defaultMessage = BackendStrings::getAllFormsStrings()['submission_held_default'];

        /**
         * The message shown after a submission was held.
         *
         * @since 1.7.0
         *
         * @param string $message
         * @param int $formId
         * @param array<string, mixed> $submissionData
         * @param array<int, mixed> $formFields
         * @param int $entryId The held entry.
         * @param string $lifecycleStatus The status the submission was held under.
         */
        try {
            $message = apply_filters(
                'ivyforms/form/held_confirmation_message',
                $defaultMessage,
                $formId,
                $submissionData,
                $formFields,
                $entryId,
                $lifecycleStatus
            );
        } catch (\Throwable $exception) {
            self::logListenerFailure('held_confirmation_message', $entryId, $exception);
            $message = $defaultMessage;
        }
        if (!is_string($message)) {
            $message = $defaultMessage;
        }

        return [
            'message' => $message,
            'result' => [
                'id' => 0,
                'type' => 'successMessage',
                'message' => $message,
                'showForm' => false,
                'url' => '',
                'pageUrl' => '',
                'isDefault' => false,
            ],
        ];
    }
}
