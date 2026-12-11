<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Form;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Field\FieldService;
use IvyForms\Services\Form\FormPrivacySettingsGuard;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class UpdateFormController
 */
class UpdateFormController extends Controller
{
    private FormService $formService;
    private FieldService $fieldService;
    private FormPrivacySettingsGuard $privacySettingsGuard;

    public function __construct(
        FormService $formService,
        FieldService $fieldService,
        FormPrivacySettingsGuard $privacySettingsGuard
    ) {
        $this->formService = $formService;
        $this->fieldService = $fieldService;
        $this->privacySettingsGuard = $privacySettingsGuard;
    }

    /**
     * @param WP_REST_Request<array<string,mixed>> $data
     * @return WP_REST_Response
     * @throws QueryExecutionException
     * @throws InvalidArgumentException|ValidationException|ForbiddenException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        if (empty($data->get_params())) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_request_data']
            );
        }

        $formId = (int) $data->get_param('id');

        // Refuse a trashed id before anything is written, regardless of the payload shape.
        $storedForm = $formId > 0 ? $this->formService->getActiveFormById($formId) : null;

        // The route lets anyone who may edit forms in; changing the automatic deletion of
        // entries also takes the permission to delete them.
        $params = Sanitizer::sanitizeFormData(
            $this->privacySettingsGuard->forUpdateRequest(
                $this->formService->withPreservedFormType($data->get_params(), $formId),
                $formId,
                $storedForm
            )
        );

        $this->fieldService->validateFieldsType($params['fields']);

        // A save that leaves the privacy settings alone or sends the stored ones writes the ones
        // stored when it commits, not the copy read above, so a concurrent save that turned
        // automatic deletion off stays off.
        [$formId, $form] = $this->formService->updateFormOrFail(
            $params,
            FormPrivacySettingsGuard::writesStored(
                $data->get_params(),
                FormPrivacySettingsGuard::storedOf($storedForm)
            )
        );
        if (!$formId) {
            throw new QueryExecutionException(BackendStrings::getAllFormsStrings()['failed_to_update_form'] . '.');
        }

        $existingFieldIds = $this->fieldService->collectExistingFieldIds($formId);
        $submittedFieldIds = [];

        if (!empty($params['fields'])) {
            $submittedFieldIds = $this->fieldService->updateFieldsWithOptions(
                $params['fields'],
                $formId
            );
        }

        if (!empty($existingFieldIds)) {
            $idsToDelete = array_diff($existingFieldIds, $submittedFieldIds);
            if (!empty($idsToDelete)) {
                $this->fieldService->deleteFields($idsToDelete);
            }
        }

        /**
         * After a form row (and fields) are persisted.
         *
         * @param \IvyForms\Entity\Form\Form $form
         * @param int $formId
         * @param string $context create|update
         */
        do_action('ivyforms/form/after_persist', $form, $formId, 'update');

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data' => $form->toArray()
        ], 200);
    }
}
