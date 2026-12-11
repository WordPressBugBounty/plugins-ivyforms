<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Security\Akismet;

use IvyForms\Common\Helpers\EntryHelper;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Entity\Form\Form;
use IvyForms\Services\Security\Common\IpDetectionService;

/**
 * Builds the body of an Akismet request for a contact form submission.
 *
 * The only place that decides which fields are free typed text and which field of a type becomes
 * the author, so a check and a later rebuilt report follow the same rule. The body never contains
 * the API key.
 *
 * @see https://akismet.com/developers/detailed-docs/building-your-application/use-akismet-to-filter-contact-form-submissions/
 */
class AkismetCommentBuilder
{
    public const ACTION_COMMENT_CHECK = 'comment-check';
    public const ACTION_SUBMIT_SPAM = 'submit-spam';
    public const ACTION_SUBMIT_HAM = 'submit-ham';

    /** Field types a visitor types freely. Selections, numbers, dates and files are left out. */
    private const FREE_TEXT_TYPES = ['text', 'textarea', 'name', 'email', 'phone', 'website'];

    /** The first filled field of these types, in display order, describes the author. */
    private const AUTHOR_PARAMETERS = [
        'name'    => 'comment_author',
        'email'   => 'comment_author_email',
        'website' => 'comment_author_url',
    ];

    private const FIELD_PARAMETER_PREFIX = 'contact_form_field_';

    /**
     * Body for checking a submission that is being processed in this request.
     *
     * @param array<int, object> $formFields Form fields in display order.
     * @param array<int|string, mixed> $submissionData Sanitized values keyed by field id.
     *
     * @return array<string, string>
     */
    public function buildForSubmission(Form $form, array $formFields, array $submissionData): array
    {
        $postId = (int) ($submissionData['postId'] ?? 0);
        $permalink = $postId > 0 ? (string) get_permalink($postId) : '';

        $commentFields = $this->withoutEmptyValues([
            'blog'         => home_url('/'),
            'user_ip'      => IpDetectionService::getUserIpAddress() ?: IpDetectionService::getUserIpAddress(true),
            'user_agent'   => EntryHelper::getUserAgent(),
            'referrer'     => is_scalar($submissionData['referer'] ?? null) ? (string) $submissionData['referer'] : '',
            'permalink'    => $permalink !== '' ? $permalink : (string) EntryHelper::getSourceURL(),
            'comment_type' => 'contact_form',
            'user_role'    => $this->currentUserManagesSite() ? 'administrator' : '',
        ]);

        $commentFields += $this->buildContactFields(
            $formFields,
            $this->resolveSubmittedValues($formFields, $submissionData)
        );

        return $this->applyFilter($commentFields, $form, null, self::ACTION_COMMENT_CHECK);
    }

    /**
     * Body for reporting a stored entry whose original check was not kept. It carries what the
     * entry still knows (IP address, user agent, page), which is less than the original check had.
     *
     * @param array<int, object> $formFields Form fields in display order.
     * @param array<int, string> $valuesByFieldId Stored entry values keyed by field id.
     * @param string $action ACTION_SUBMIT_SPAM or ACTION_SUBMIT_HAM.
     *
     * @return array<string, string>
     */
    public function buildForEntry(
        Form $form,
        array $formFields,
        Entry $entry,
        array $valuesByFieldId,
        string $action
    ): array {
        $commentFields = $this->withoutEmptyValues([
            'blog'         => home_url('/'),
            'user_ip'      => (string) $entry->getIpAddress(),
            'user_agent'   => (string) $entry->getUserAgent(),
            'permalink'    => (string) $entry->getSourceURL(),
            'comment_type' => 'contact_form',
        ]);

        $commentFields += $this->buildContactFields($formFields, $valuesByFieldId);

        return $this->applyFilter($commentFields, $form, $entry, $action);
    }

    /**
     * @param array<string, string> $commentFields
     *
     * @return array<string, string>
     */
    private function applyFilter(array $commentFields, Form $form, ?Entry $entry, string $action): array
    {
        /**
         * Filters the body of an Akismet request before it is sent and stored.
         *
         * Runs once per request body that is built: for the check of a submission, and for a
         * report of an entry whose original check was not kept. A stored check body is replayed
         * as it is and does not pass this filter again.
         *
         * @since 1.7.0
         *
         * @param array<string, string> $commentFields Request parameters, without `api_key`.
         * @param Form                  $form          The form the submission belongs to.
         * @param Entry|null            $entry         The reported entry, or null for a check.
         * @param string                $action        `comment-check`, `submit-spam` or `submit-ham`.
         */
        /** @var mixed $filtered A callback may return anything. */
        $filtered = apply_filters('ivyforms/akismet/comment_fields', $commentFields, $form, $entry, $action);

        return is_array($filtered) ? $this->normalizeCommentFields($filtered) : $commentFields;
    }

    /**
     * Keep scalar parameters as strings; `api_key` is only ever added by the API client.
     *
     * @param array<mixed> $commentFields
     *
     * @return array<string, string>
     */
    public function normalizeCommentFields(array $commentFields): array
    {
        $normalized = [];
        foreach ($commentFields as $parameter => $value) {
            if (!is_string($parameter) || $parameter === 'api_key' || !is_scalar($value)) {
                continue;
            }

            $normalized[$parameter] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }

        return $this->withoutEmptyValues($normalized);
    }

    /**
     * One string value per field, with a compound field (name) joined from its filled parts.
     *
     * @param array<int, object> $formFields
     * @param array<int|string, mixed> $submissionData
     *
     * @return array<int, string>
     */
    private function resolveSubmittedValues(array $formFields, array $submissionData): array
    {
        $parentChildrenMap = EntryHelper::buildParentChildrenMap($formFields);
        $parentSubfieldKeys = EntryHelper::buildParentSubfieldKeys($parentChildrenMap, $submissionData, $formFields);

        $valuesByFieldId = [];
        foreach ($formFields as $field) {
            $fieldId = (int) $field->getId();
            $value = EntryHelper::getParentSubfieldValue(
                $fieldId,
                $field->getParentId(),
                $submissionData,
                $parentSubfieldKeys
            );

            if ($value === null && isset($parentChildrenMap[$fieldId])) {
                $value = EntryHelper::getCompoundFieldValue(
                    $fieldId,
                    $parentChildrenMap,
                    $parentSubfieldKeys,
                    $submissionData
                );
            }

            if ($value === null) {
                $value = $submissionData[$fieldId] ?? '';
            }

            $valuesByFieldId[$fieldId] = is_scalar($value) ? (string) $value : '';
        }

        return $valuesByFieldId;
    }

    /**
     * The author parameters and one `contact_form_field_*` parameter per other filled free-text
     * field. Empty fields send nothing.
     *
     * @param array<int, object> $formFields
     * @param array<int, string> $valuesByFieldId
     *
     * @return array<string, string>
     */
    private function buildContactFields(array $formFields, array $valuesByFieldId): array
    {
        $fieldsById = [];
        foreach ($formFields as $field) {
            $fieldsById[(int) $field->getId()] = $field;
        }

        $contactFields = [];
        foreach ($formFields as $field) {
            $value = trim((string) ($valuesByFieldId[(int) $field->getId()] ?? ''));
            $parentField = $fieldsById[(int) $field->getParentId()] ?? null;
            if ($value === '' || !$this->isFreeText($field, $parentField)) {
                continue;
            }

            $authorParameter = self::AUTHOR_PARAMETERS[$field->getType()] ?? null;
            if ($authorParameter !== null && !isset($contactFields[$authorParameter])) {
                $contactFields[$authorParameter] = $value;
                continue;
            }

            $contactFields[$this->fieldParameter($field, $parentField, $contactFields)] = $value;
        }

        return $contactFields;
    }

    /**
     * A name is sent once, joined, by its parent field, so its parts are skipped. An address is
     * the opposite: only its typed parts are sent, each as its own field.
     */
    private function isFreeText(object $field, ?object $parentField): bool
    {
        if ($parentField !== null && $parentField->getType() === 'name') {
            return false;
        }

        return in_array($field->getType(), self::FREE_TEXT_TYPES, true);
    }

    /**
     * `contact_form_field_{label}`: the label in lowercase with every run of other characters as
     * one underscore. A label used twice gets a numeric suffix.
     *
     * @param array<string, string> $usedParameters
     */
    private function fieldParameter(object $field, ?object $parentField, array $usedParameters): string
    {
        $label = (string) $field->getFieldGeneralSettings()->getLabel();
        if ($parentField !== null) {
            $label = $parentField->getFieldGeneralSettings()->getLabel() . ' ' . $label;
        }

        $name = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(remove_accents($label))), '_');
        if ($name === '') {
            $name = $field->getType() . '_' . $field->getId();
        }

        $parameter = self::FIELD_PARAMETER_PREFIX . $name;
        $suffix = 2;
        while (isset($usedParameters[$parameter])) {
            $parameter = self::FIELD_PARAMETER_PREFIX . $name . '_' . $suffix;
            $suffix++;
        }

        return $parameter;
    }

    /**
     * Akismet answers `false` for an administrator, so people who manage the site are checked and
     * never marked, and their check body is still there to report later.
     */
    private function currentUserManagesSite(): bool
    {
        if (!is_user_logged_in()) {
            return false;
        }

        return current_user_can('manage_options') || (is_multisite() && is_super_admin());
    }

    /**
     * @param array<string, string> $commentFields
     *
     * @return array<string, string>
     */
    private function withoutEmptyValues(array $commentFields): array
    {
        return array_filter($commentFields, static function (string $value): bool {
            return $value !== '';
        });
    }
}
