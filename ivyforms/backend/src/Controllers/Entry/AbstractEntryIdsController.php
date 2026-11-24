<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Permissions\PermissionResourceResolver;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;

/**
 * Shared request handling for the bulk entry actions that take an `ids` list
 * (trash, restore, permanent delete): nonce, sanitizing and the per-form delete permission.
 */
abstract class AbstractEntryIdsController extends Controller
{
    protected EntryService $entryService;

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
     * Verify the nonce, read `ids` and make sure the user may delete entries of every owning form.
     *
     * @param WP_REST_Request<array<string, mixed>> $data
     * @return list<int>
     * @throws InvalidArgumentException
     * @throws ForbiddenException
     */
    protected function readAuthorizedEntryIds(WP_REST_Request $data): array
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        if (empty($data->get_params())) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_request_data']
            );
        }

        $ids = Sanitizer::sanitizeIds((array) $data->get_param('ids'));
        if ($ids === []) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_or_missing_ids']
            );
        }

        $formIdsByEntryId = $this->permissionResourceResolver->formIdsFromEntryIds($ids);

        foreach ($ids as $entryId) {
            if (!isset($formIdsByEntryId[(int) $entryId])) {
                throw new ForbiddenException('forbidden');
            }
        }

        foreach (array_unique(array_values($formIdsByEntryId)) as $formId) {
            if (!$this->routePermissionService->canDeleteEntries($formId)) {
                throw new ForbiddenException('forbidden');
            }
        }

        return $ids;
    }
}
