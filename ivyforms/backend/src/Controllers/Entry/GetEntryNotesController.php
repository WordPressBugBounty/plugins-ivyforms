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
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Entry\EntryNoteService;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * GET /entry/{id}/notes: the entry's notes, oldest first.
 */
class GetEntryNotesController extends Controller
{
    private EntryNoteService $entryNoteService;
    private EntryService $entryService;
    private FormService $formService;

    public function __construct(
        EntryNoteService $entryNoteService,
        EntryService $entryService,
        FormService $formService
    ) {
        $this->entryNoteService = $entryNoteService;
        $this->entryService     = $entryService;
        $this->formService      = $formService;
    }

    /**
     * @throws ForbiddenException|InvalidArgumentException|NotFoundException|QueryExecutionException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        $entryId = Sanitizer::sanitizeId((int) $data->get_param('id'));

        $entry = $this->entryService->getEntryManager()->getEntry($entryId);
        // As in GetEntryController: while the form is in Trash its entries read as missing.
        if ($this->formService->isFormTrashed((int) $entry->getFormId())) {
            throw new NotFoundException(BackendStrings::getExceptionStrings()['entry_not_found']);
        }

        return new WP_REST_Response([
            'notes' => $this->entryNoteService->getNotes($entryId),
        ], 200);
    }
}
