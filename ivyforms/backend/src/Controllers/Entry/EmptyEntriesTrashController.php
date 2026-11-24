<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Services\Permissions\PermissionResourceResolver;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Permanently deletes every individually trashed entry the current user is allowed to delete.
 * The id list is resolved server-side; the optional `formId` limits it to one form, matching
 * the entries list when it is filtered by form.
 */
class EmptyEntriesTrashController extends Controller
{
    private EntryService $entryService;

    private RoutePermissionService $routePermissionService;

    private PermissionResourceResolver $permissionResourceResolver;

    public function __construct(
        EntryService $entryService,
        RoutePermissionService $routePermissionService,
        PermissionResourceResolver $permissionResourceResolver
    ) {
        $this->entryService               = $entryService;
        $this->routePermissionService     = $routePermissionService;
        $this->permissionResourceResolver = $permissionResourceResolver;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     * @throws QueryExecutionException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        $formId = 0;
        if (!empty($data->get_param('formId'))) {
            $formId = Sanitizer::sanitizePositiveIntParam($data->get_param('formId'));
        }

        $filterAllowedIds = IvyFormsAccess::hasImplicitElevatedAccess()
            ? null
            : function (array $entryIds): array {
                return $this->filterDeletableEntryIds($entryIds);
            };

        // A large Trash is emptied over several requests: the admin repeats this one until `done`.
        $result = $this->entryService->getTrashManager()->emptyTrash(
            $filterAllowedIds,
            $formId,
            TrashQueryHelper::deleteDeadline()
        );

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => $result,
        ], 200);
    }

    /**
     * Keep only the entries whose owning form the current user may delete entries of.
     *
     * @param list<int> $entryIds
     * @return list<int>
     */
    private function filterDeletableEntryIds(array $entryIds): array
    {
        $formIdsByEntryId = $this->permissionResourceResolver->formIdsFromEntryIds($entryIds);

        $allowed = [];
        foreach ($formIdsByEntryId as $entryId => $formId) {
            if ($this->routePermissionService->canDeleteEntries($formId)) {
                $allowed[] = (int) $entryId;
            }
        }

        return $allowed;
    }
}
