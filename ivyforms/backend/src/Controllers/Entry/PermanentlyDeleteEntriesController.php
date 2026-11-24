<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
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
 * Permanently removes entries together with their field values.
 */
class PermanentlyDeleteEntriesController extends AbstractEntryIdsController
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

        // A large selection is finished over several requests: the admin sends `remainingIds` again.
        // Only entries still in Trash: one restored between two requests stays.
        $trashManager = $this->entryService->getTrashManager();
        $result       = $trashManager->permanentlyDeleteEntriesUntil(
            $trashManager->filterTrashedIds($ids),
            TrashQueryHelper::deleteDeadline()
        );

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => [
                'deleted'      => $result['deleted'],
                'done'         => $result['remainingIds'] === [],
                'remainingIds' => $result['remainingIds'],
            ],
        ], 200);
    }
}
