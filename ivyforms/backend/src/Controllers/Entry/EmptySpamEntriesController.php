<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Controllers\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Entry\SpamEntryService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Permanently deletes the spam entries of one form, or of every form the user may delete from.
 */
class EmptySpamEntriesController extends Controller
{
    private SpamEntryService $spamEntryService;
    private FormService $formService;
    private RoutePermissionService $routePermissionService;

    public function __construct(
        SpamEntryService $spamEntryService,
        FormService $formService,
        RoutePermissionService $routePermissionService
    ) {
        $this->spamEntryService = $spamEntryService;
        $this->formService = $formService;
        $this->routePermissionService = $routePermissionService;
    }

    /**
     * @param WP_REST_Request $data
     *
     * @return WP_REST_Response
     *
     * @throws ForbiddenException|InvalidArgumentException|QueryExecutionException
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        // Verify the nonce
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        $formIdParam = $data->get_param('formId');
        $formId = is_scalar($formIdParam) ? Sanitizer::sanitizeId((int) $formIdParam) : 0;

        if ($formId > 0 && !$this->routePermissionService->canDeleteEntries($formId)) {
            throw new ForbiddenException('forbidden');
        }

        $result = $formId > 0
            ? $this->spamEntryService->emptySpam($formId, null)
            : $this->spamEntryService->emptySpam(null, $this->getDeletableFormIds());

        return new WP_REST_Response([
            'message' => BackendStrings::getCommonStrings()['ok'],
            'data'    => $result,
        ], 200);
    }

    /**
     * Forms whose entries the current user may delete, or null when that is every form.
     *
     * @return int[]|null
     */
    private function getDeletableFormIds(): ?array
    {
        if (IvyFormsAccess::hasImplicitElevatedAccess()) {
            return null;
        }

        return array_values(array_filter(
            array_map('intval', $this->formService->getAllFormIds()),
            function (int $formId): bool {
                return $this->routePermissionService->canDeleteEntries($formId);
            }
        ));
    }
}
