<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Entry;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Repository\Entry\SpamEntryRepositoryInterface;

/**
 * The spam view of the entries list: emptying it.
 */
class SpamEntryService
{
    private const DELETE_BATCH = 200;

    /** Batches one request deletes; the response says whether spam is left for another request. */
    private const MAX_BATCHES = 25;

    private SpamEntryRepositoryInterface $spamEntryRepository;
    private EntryService $entryService;

    public function __construct(SpamEntryRepositoryInterface $spamEntryRepository, EntryService $entryService)
    {
        $this->spamEntryRepository = $spamEntryRepository;
        $this->entryService = $entryService;
    }

    /**
     * Permanently delete spam entries the same way Trash does: the `ivyforms/entry/before_delete`
     * hook, uploaded files, field values and rows. Spam in Trash, or of a form in Trash, stays.
     * Nothing is reported to Akismet.
     *
     * @param int|null $formId Only this form's spam, or every form's when null.
     * @param int[]|null $allowedFormIds Only spam of these forms, or no restriction when null.
     *
     * @return array{deleted: int, hasMore: bool}
     *
     * @throws InvalidArgumentException|QueryExecutionException
     */
    public function emptySpam(?int $formId, ?array $allowedFormIds): array
    {
        $trashManager = $this->entryService->getTrashManager();
        $deadline = TrashQueryHelper::deleteDeadline();

        $deleted = 0;
        for ($batch = 0; $batch < self::MAX_BATCHES; $batch++) {
            if ($batch > 0 && microtime(true) >= $deadline) {
                break;
            }

            $spamEntryIds = $this->spamEntryRepository->findSpamEntryIds($formId, $allowedFormIds, self::DELETE_BATCH);
            if ($spamEntryIds === []) {
                return ['deleted' => $deleted, 'hasMore' => false];
            }

            $deleted += $trashManager->permanentlyDeleteEntries($spamEntryIds);
        }

        $hasMore = $this->spamEntryRepository->findSpamEntryIds($formId, $allowedFormIds, 1) !== [];

        return ['deleted' => $deleted, 'hasMore' => $hasMore];
    }
}
