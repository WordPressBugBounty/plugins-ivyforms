<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Controllers\Pdf;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Pdf\PdfAccessService;
use IvyForms\Services\Pdf\PdfDownloadResponse;
use IvyForms\Services\Pdf\PdfGenerationService;
use IvyForms\Services\Permissions\PermissionResourceResolver;
use IvyForms\Services\Translations\BackendStrings;
use Throwable;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Sends the PDF of one entry to a signed-in user.
 *
 * Does not extend the JSON controller base: a successful response carries the document.
 * A failure is a JSON message the admin shows as it is, never the engine's own error.
 */
class DownloadEntryPdfController
{
    private PdfGenerationService $generation;

    private PdfAccessService $access;

    private PermissionResourceResolver $resourceResolver;

    private FormService $formService;

    public function __construct(
        PdfGenerationService $generation,
        PdfAccessService $access,
        PermissionResourceResolver $resourceResolver,
        FormService $formService
    ) {
        $this->generation       = $generation;
        $this->access           = $access;
        $this->resourceResolver = $resourceResolver;
        $this->formService      = $formService;
    }

    /**
     * @param WP_REST_Request<array<string, mixed>> $data
     */
    public function handle(WP_REST_Request $data): WP_REST_Response
    {
        try {
            return PdfDownloadResponse::from($this->generation->generate($this->requestedEntryId($data)));
        } catch (ForbiddenException $exception) {
            return $this->fail(403, $exception->getMessage());
        } catch (NotFoundException $exception) {
            return $this->fail(404, $exception->getMessage());
        } catch (InvalidArgumentException $exception) {
            return $this->fail(400, $exception->getMessage());
        } catch (Throwable $exception) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('IvyForms PDF download failed: ' . $exception->getMessage());
            }

            return $this->fail(500, BackendStrings::getPdfStrings()['pdf_generation_failed']);
        }
    }

    /**
     * @param WP_REST_Request<array<string, mixed>> $data
     *
     * @throws ForbiddenException
     * @throws InvalidArgumentException
     * @throws NotFoundException
     */
    private function requestedEntryId(WP_REST_Request $data): int
    {
        $nonce = $data->get_header('X-WP-Nonce');
        Sanitizer::verifyNonce(is_string($nonce) ? $nonce : null);

        $entryId = Sanitizer::sanitizeId((int) $data->get_param('id'));
        $formId  = $this->resourceResolver->formIdFromEntryId($entryId);
        // Entries travel with their form: while the form is in Trash its entries read as missing.
        if ($formId === null || $this->formService->isFormTrashed($formId)) {
            throw new NotFoundException(BackendStrings::getExceptionStrings()['entry_not_found']);
        }

        if (!$this->access->canDownloadEntryPdf($entryId)) {
            throw new ForbiddenException(BackendStrings::getPdfStrings()['pdf_download_forbidden']);
        }

        return $entryId;
    }

    private function fail(int $status, string $message): WP_REST_Response
    {
        return new WP_REST_Response(
            [
                'message' => $message,
                'data'    => [],
            ],
            $status
        );
    }
}
