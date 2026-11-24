<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Trash All on the entries list of one form: moves every submitted entry of `formId` to Trash.
 */
class TrashAllEntriesController extends Controller
{
    private EntryService $entryService;

    private FormService $formService;

    private RoutePermissionService $routePermissionService;

    public function __construct(
        EntryService $entryService,
        FormService $formService,
        RoutePermissionService $routePermissionService
    ) {
        $this->entryService           = $entryService;
        $this->formService            = $formService;
        $this->routePermissionService = $routePermissionService;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     * @throws InvalidArgumentException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws QueryExecutionException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        if (empty($data->get_param('formId'))) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['form_id_required']
            );
        }

        $formId = Sanitizer::sanitizePositiveIntParam($data->get_param('formId'));

        if (!$this->routePermissionService->canDeleteEntries($formId)) {
            throw new ForbiddenException('forbidden');
        }

        // Entries of a form in Trash travel with the form, so its list has no Trash All.
        $this->formService->getActiveFormById($formId);

        // A large form is moved over several requests: the admin repeats this one until `done`.
        $result = $this->entryService->getTrashManager()->trashEntriesByFormId(
            $formId,
            TrashQueryHelper::deleteDeadline()
        );

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => $result,
        ], 200);
    }
}
