<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Restores entries from Trash with their previous read/starred state.
 */
class RestoreEntriesController extends AbstractEntryIdsController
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

        $restored = $this->entryService->getTrashManager()->restoreEntries($ids);

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => ['restored' => $restored],
        ], 200);
    }
}
