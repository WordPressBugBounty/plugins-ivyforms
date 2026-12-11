<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Amelia\AmeliaService;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Permissions\PermissionGate;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class GetEntryController
 *
 * @package IvyForms\Controllers\Entry
 */
class GetEntryController extends Controller
{
    private EntryService $entryService;
    private AmeliaService $ameliaService;
    private FormService $formService;
    private PermissionGate $permissionGate;

    public function __construct(
        EntryService $entryService,
        AmeliaService $ameliaService,
        FormService $formService,
        PermissionGate $permissionGate
    ) {
        $this->entryService   = $entryService;
        $this->ameliaService  = $ameliaService;
        $this->formService    = $formService;
        $this->permissionGate = $permissionGate;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     *
     * @throws NotFoundException
     * @throws InvalidArgumentException|ForbiddenException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        // Check if the entry ID is provided
        if (empty($data->get_params())) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['entry_id_required']
            );
        }

        $entryId = Sanitizer::sanitizeId($data->get_param('id'));

        $entry = $this->entryService->getEntryManager()->getEntry($entryId);
        // Entries travel with their form: while the form is in Trash its entries read as missing.
        if ($this->formService->isFormTrashed((int) $entry->getFormId())) {
            throw new NotFoundException(BackendStrings::getExceptionStrings()['entry_not_found']);
        }
        $entryArray = $entry->toArray();
        $entryArray['ameliaBookingUrls'] = $this->ameliaService->getBookingUrlsByEntryId($entryId);
        // For this entry's form: a grant limited to other forms does not open edit mode here.
        $entryArray['canEdit'] = $this->permissionGate->canEditEntrySubmissions((int) $entry->getFormId());

        $entryFields = $this->entryService->getEntryFieldManager()->getEntryFields([$entryArray], false, true);

        $response = [
            'entry' => $entryArray,
            'fields' => $entryFields,
        ];

        /**
         * Filters the single-entry response payload before it is returned to the admin UI.
         *
         * @since 0.4.0
         *
         * @param array{entry: array<string, mixed>, fields: array<int, mixed>} $response Entry payload.
         * @param int                                                            $entryId  Entry ID.
         */
        $filteredResponse = apply_filters('ivyforms/entry/get_response', $response, $entryId);

        return new WP_REST_Response($filteredResponse, 200);
    }
}
