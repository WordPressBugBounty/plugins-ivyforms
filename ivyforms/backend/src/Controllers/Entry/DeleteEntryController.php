<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Moves one entry to Trash. The route's permission callback already checked the owning form.
 * While Trash is off (flag off or schema not ready), the entry is deleted permanently, as before.
 *
 * @package IvyForms\Application\Controllers\Entry
 */
class DeleteEntryController extends Controller
{
    private EntryService $entryService;

    public function __construct(
        EntryService $entryService
    ) {
        $this->entryService = $entryService;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     *
     * @throws ForbiddenException
     * @throws InvalidArgumentException
     * @throws QueryExecutionException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        // Check if the entry ID is provided
        if (empty($data->get_param('id'))) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['entry_id_required']
            );
        }
        $id = Sanitizer::sanitizeId($data->get_param('id'));

        if (!TrashQueryHelper::isTrashEnabled()) {
            $this->entryService->getTrashManager()->permanentlyDeleteEntries([$id]);

            return new WP_REST_Response([
                'message' => BackendStrings::getCommonStrings()['ok'],
                'data'    => null,
            ], 200);
        }

        $trashed = $this->entryService->getTrashManager()->trashEntries([$id]);

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => ['trashed' => $trashed],
        ], 200);
    }
}
