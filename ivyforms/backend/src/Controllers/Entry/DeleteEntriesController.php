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
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Moves entries to Trash. Permanent removal lives in {@see PermanentlyDeleteEntriesController}.
 * While Trash is off (flag off or schema not ready), the entries are deleted permanently, as before.
 */
class DeleteEntriesController extends AbstractEntryIdsController
{
    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     * @throws InvalidArgumentException
     * @throws ForbiddenException
     * @throws QueryExecutionException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        $ids = $this->readAuthorizedEntryIds($data);

        if (!TrashQueryHelper::isTrashEnabled()) {
            $this->entryService->getTrashManager()->permanentlyDeleteEntries($ids);

            return new WP_REST_Response([
                'message' => BackendStrings::getCommonStrings()['ok'],
                'data'    => null,
            ], 200);
        }

        $trashed = $this->entryService->getTrashManager()->trashEntries($ids);

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => ['trashed' => $trashed],
        ], 200);
    }
}
