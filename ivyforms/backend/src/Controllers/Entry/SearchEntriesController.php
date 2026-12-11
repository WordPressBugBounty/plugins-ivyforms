<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Factory\Entry\EntryFactory;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Permissions\AdminFormListPermissionService;
use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Services\Permissions\PermissionGate;
use IvyForms\Services\Security\Akismet\AkismetSettingsStore;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

class SearchEntriesController extends Controller
{
    private EntryService $entryService;

    private FormService $formService;

    private AdminFormListPermissionService $adminFormListPermissionService;

    private PermissionGate $permissionGate;
    private AkismetSettingsStore $akismetSettingsStore;

    public function __construct(
        EntryService $entryService,
        FormService $formService,
        AdminFormListPermissionService $adminFormListPermissionService,
        PermissionGate $permissionGate,
        AkismetSettingsStore $akismetSettingsStore
    ) {
        $this->entryService                     = $entryService;
        $this->formService                      = $formService;
        $this->adminFormListPermissionService   = $adminFormListPermissionService;
        $this->permissionGate                   = $permissionGate;
        $this->akismetSettingsStore             = $akismetSettingsStore;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     * @throws ForbiddenException
     * @throws InvalidArgumentException
     * @throws ValidationException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        // Sanitize the filtering data
        $params = Sanitizer::sanitizeSearchParams($data->get_query_params());

        if (!IvyFormsAccess::hasImplicitElevatedAccess()) {
            $allIdsUnique = $this->formService->getAllFormIds();
            $visibleIds   = $this->adminFormListPermissionService->filterFormIdsVisibleInEntryLists($allIdsUnique);
            if ($visibleIds !== $allIdsUnique) {
                $params['visibleFormIds'] = $visibleIds;
            }
        }

        // Call the searchEntries method
        $entriesArr = $this->entryService->getEntryManager()->searchEntries($params);

        // Map the data to Entry entities. Each row says whether its form allows editing, since an
        // Edit entries grant can be limited to other forms; it is checked once per form.
        $canEditByForm = [];
        $entries = array_map(function ($entryData) use (&$canEditByForm) {
            $entryArray = EntryFactory::create($entryData)->toArray();
            $formId     = (int) $entryArray['formId'];
            if (!array_key_exists($formId, $canEditByForm)) {
                $canEditByForm[$formId] = $this->permissionGate->canEditEntrySubmissions($formId);
            }
            $entryArray['canEdit'] = $canEditByForm[$formId];
            return $entryArray;
        }, $entriesArr['data']);

        /**
         * Add per-entry keys to the rows of the entries list (e.g. a quiz score).
         *
         * @since 1.6.0
         *
         * @param array<int, array<string, mixed>> $entries Entry rows of the current page
         * @param array<string, mixed> $params Sanitized search params
         */
        $filteredEntries = apply_filters('ivyforms/entries/search_rows', $entries, $params);
        /** @var mixed $filteredEntries Callbacks may return anything; only an array replaces the rows. */
        $entries = is_array($filteredEntries) ? $filteredEntries : $entries;

        $filterCount = $this->entryService->getEntryManager()->getFilterCount($params);
        if (AkismetSettingsStore::isFeatureEnabled() && !empty($params['filters']['formId'])) {
            // Rejected spam leaves no entry, so the selected form's count is the only trace of it.
            $filterCount['spamRejectedCount'] = $this->akismetSettingsStore->getRejectCount(
                (int) $params['filters']['formId']
            );
        }
        // Pass `true` to retrieve raw field values for the result table.
        $entryFields = $this->entryService->getEntryFieldManager()->getEntryFields($entriesArr['data'], true, true);
        $formIdToName = $entriesArr['formIdToName'] ?? [];

        // Return the response with data and meta
        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data' => [
                'data' => $entries,
                'meta' => $entriesArr['meta'] ?? [],
                'filterCount' => $filterCount,
                'entryFields' => $entryFields,
                'formIdToName' => $formIdToName,
            ],
        ], 200);
    }
}
