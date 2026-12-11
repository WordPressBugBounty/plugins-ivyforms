<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Field;

use IvyForms\Services\Shortcode\ShortcodeService;

/**
 * Hooks of dynamic choices (IVY-1561), registered only while the dynamic-choices flag is on.
 *
 * A submitted choice is the post or term ID. The visitor's request keeps the IDs, so add-ons
 * (e.g. post creation) can use them, while the stored entry keeps the title it was submitted
 * with: renaming or deleting the post or term later does not change old entries.
 */
class DynamicChoicesHooks
{
    private DynamicChoicesService $dynamicChoicesService;

    public function __construct(DynamicChoicesService $dynamicChoicesService)
    {
        $this->dynamicChoicesService = $dynamicChoicesService;
    }

    public function register(): void
    {
        ShortcodeService::setDynamicChoicesService($this->dynamicChoicesService);

        // First, so add-ons that change submitted values (e.g. Smart Logic) see only live choices.
        add_filter('ivyforms/form/filter_submission_data', [$this, 'restrictSubmissionData'], 1, 2);
        // First, so the other placeholder filters get the title, as for a stored entry.
        add_filter('ivyforms/placeholder/filter_field_value', [$this, 'formatPlaceholderValue'], 1, 2);
        add_filter('ivyforms/entry/field/before_create', [$this, 'storeChoiceLabels'], 10, 4);
    }

    /**
     * @param mixed $submissionData
     * @param mixed $formFields
     * @return mixed
     */
    public function restrictSubmissionData($submissionData, $formFields)
    {
        if (!is_array($submissionData) || !is_array($formFields)) {
            return $submissionData;
        }

        return $this->dynamicChoicesService->restrictSubmissionData($formFields, $submissionData);
    }

    /**
     * @param mixed $value
     * @param object $field
     * @return mixed
     */
    public function formatPlaceholderValue($value, $field)
    {
        return $this->dynamicChoicesService->formatValueForDisplay($field, $value);
    }

    /**
     * A submitted entry stores the titles; a Save & Continue draft keeps the IDs, so the
     * resumed form can select them again. Fields inside a parent (e.g. a Pro repeater) are
     * stored in the parent's encoding and are left as they are, as the submission filter does.
     *
     * @param mixed $entryFieldData
     * @param object $field
     * @param mixed $submissionData
     * @return mixed
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter) The filter passes the submission before the context
     */
    public function storeChoiceLabels($entryFieldData, $field, $submissionData = [], string $context = 'submit')
    {
        if ($context !== 'submit' || !is_array($entryFieldData) || !isset($entryFieldData['fieldValue'])) {
            return $entryFieldData;
        }

        if (method_exists($field, 'getParentId') && (int) $field->getParentId() > 0) {
            return $entryFieldData;
        }

        $entryFieldData['fieldValue'] = $this->dynamicChoicesService->formatValueForDisplay(
            $field,
            $entryFieldData['fieldValue']
        );

        return $entryFieldData;
    }
}
