<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Form;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Repository\Form\FormRepositoryInterface;
use IvyForms\Services\Confirmation\ConfirmationService;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Field\FieldService;
use IvyForms\Services\Notification\NotificationService;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Moves forms in and out of Trash and owns the permanent-delete cascade.
 *
 * Trash is a state: nothing here expires on its own. `ivyforms/form/before_delete`
 * fires only from the permanent path, so listeners can tear down linked resources
 * without racing a possible Restore.
 *
 * Once a permanent delete has started on a form it can only be finished: the form is marked
 * ({@see FormDeletionMarks}) right before its own first entry goes, and
 * Restore skips it until the form row is gone, so a restored form never comes back with part of its
 * entries. Forms the delete has not reached yet are not marked and still restore.
 *
 * @package IvyForms\Services\Form
 */
class FormTrashService
{
    private FormRepositoryInterface $formRepository;
    private FormService $formService;
    private FieldService $fieldService;
    private NotificationService $notificationService;
    private ConfirmationService $confirmationService;
    private EntryService $entryService;
    private FormDeletionMarks $deletionMarks;

    public function __construct(
        FormRepositoryInterface $formRepository,
        FormService $formService,
        FieldService $fieldService,
        NotificationService $notificationService,
        ConfirmationService $confirmationService,
        EntryService $entryService,
        FormDeletionMarks $deletionMarks
    ) {
        $this->formRepository      = $formRepository;
        $this->formService         = $formService;
        $this->fieldService        = $fieldService;
        $this->notificationService = $notificationService;
        $this->confirmationService = $confirmationService;
        $this->entryService        = $entryService;
        $this->deletionMarks       = $deletionMarks;
    }

    /**
     * Stamp the form rows only; entries are hidden through the forms join and come back on Restore.
     *
     * @param list<int> $formIds
     * @return int Number of forms moved to Trash
     * @throws QueryExecutionException
     */
    public function trashForms(array $formIds): int
    {
        $formIds = $this->normalizeIds($formIds);
        if ($formIds === []) {
            return 0;
        }

        // Forms already in Trash keep their date and do not fire the hook again.
        $trashedIds = $this->formRepository->setDateTrashed($formIds, current_time('mysql'));

        foreach ($trashedIds as $formId) {
            /**
             * Fires after a form is moved to Trash.
             *
             * @since 1.6.0
             *
             * Arguments:
             * - int $formId The ID of the trashed form.
             */
            do_action('ivyforms/form/after_trash', $formId);
        }

        return count($trashedIds);
    }

    /**
     * @param list<int> $formIds
     * @return int Number of forms restored
     * @throws InvalidArgumentException When none could be restored because their permanent delete has started
     * @throws QueryExecutionException
     */
    public function restoreForms(array $formIds): int
    {
        $result = $this->restoreFormsNotBeingDeleted($formIds);
        if ($result['restored'] === 0 && $result['blockedIds'] !== []) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['form_restore_blocked_deleting']
            );
        }

        return $result['restored'];
    }

    /**
     * Restore the forms that can come back and report the ones that cannot: a form whose permanent
     * delete has started stays in Trash, the others of the same request are restored.
     *
     * @param list<int> $formIds
     * @return array{restored: int, blockedIds: list<int>} Forms restored, and the forms left in Trash
     *         because their permanent delete has started
     * @throws QueryExecutionException
     */
    public function restoreFormsNotBeingDeleted(array $formIds): array
    {
        $formIds = $this->normalizeIds($formIds);
        if ($formIds === []) {
            return ['restored' => 0, 'blockedIds' => []];
        }

        $blockedIds = $this->getIdsBeingDeleted($formIds);

        // Only forms that were in Trash come back and fire the hook.
        $restoredIds = $this->formRepository->setDateTrashed(
            array_values(array_diff($formIds, $blockedIds)),
            null
        );

        // A permanent delete that marked a form between the check above and the update still removes
        // it. Such a form goes back to Trash before any hook fires, so it is never reported as restored.
        $lateBlockedIds = $this->getIdsBeingDeleted($restoredIds);
        if ($lateBlockedIds !== []) {
            $this->formRepository->setDateTrashed($lateBlockedIds, current_time('mysql'));
            $restoredIds = array_values(array_diff($restoredIds, $lateBlockedIds));
            $blockedIds  = array_merge($blockedIds, $lateBlockedIds);
        }

        foreach ($restoredIds as $formId) {
            /**
             * Fires after a form is restored from Trash.
             *
             * @since 1.6.0
             *
             * Arguments:
             * - int $formId The ID of the restored form.
             */
            do_action('ivyforms/form/after_restore', $formId);
        }

        return ['restored' => count($restoredIds), 'blockedIds' => $blockedIds];
    }

    /**
     * Remove the forms and everything hanging off them. Works for trashed and active ids alike,
     * so `IvyFormsAPI` consumers and the admin's Delete permanently / Empty Trash share one path.
     *
     * @param list<int> $formIds
     * @return int Number of form rows deleted
     * @throws InvalidArgumentException
     * @throws QueryExecutionException
     */
    public function permanentlyDeleteForms(array $formIds): int
    {
        return $this->permanentlyDeleteFormsUntil($formIds, null)['deleted'];
    }

    /**
     * Same as permanentlyDeleteForms(), but stops once $deadline has passed. A form whose entries
     * are not all gone yet keeps its row, so it stays in Trash with its notifications, confirmations
     * and fields until a later call finishes it; nothing is left half-deleted. Forms go one by one,
     * so a request that stops (or dies) early leaves every form it did not reach untouched and restorable.
     *
     * @param list<int> $formIds
     * @param float|null $deadline {@see TrashQueryHelper::deleteDeadline()}; null deletes everything
     * @return array{deleted: int, remainingIds: list<int>} Form rows deleted, and the forms not finished yet
     * @throws InvalidArgumentException
     * @throws QueryExecutionException
     */
    public function permanentlyDeleteFormsUntil(array $formIds, ?float $deadline): array
    {
        $formIds = $this->normalizeIds($formIds);
        $deleted = 0;
        foreach ($formIds as $index => $formId) {
            // The first form always starts, so every call makes progress.
            if ($index > 0 && $deadline !== null && microtime(true) >= $deadline) {
                return ['deleted' => $deleted, 'remainingIds' => array_slice($formIds, $index)];
            }

            // Before its first entry goes, so a Restore in between cannot bring back part of the form.
            $this->deletionMarks->mark($formId);
            if (!$this->entryService->getTrashManager()->permanentlyDeleteEntriesByFormIds([$formId], $deadline)) {
                return ['deleted' => $deleted, 'remainingIds' => array_slice($formIds, $index)];
            }

            $deleted += $this->deleteFormRows([$formId]);
        }

        return ['deleted' => $deleted, 'remainingIds' => []];
    }

    /**
     * @param list<int> $formIds
     * @return list<int> The given forms that are in Trash
     * @throws QueryExecutionException
     */
    public function filterTrashedIds(array $formIds): array
    {
        return $this->formRepository->filterTrashedIds($formIds);
    }

    /**
     * @return list<int> IDs of every form currently in Trash
     * @throws QueryExecutionException
     */
    public function getTrashedFormIds(): array
    {
        return $this->formRepository->getTrashedIds();
    }

    /**
     * Permanently delete every trashed form, optionally limited to the ids the caller may delete.
     *
     * @param callable(int): bool|null $canDelete Whether the caller may delete one form;
     *        null means no restriction (implicitly elevated roles).
     * @param float|null $deadline Stop after it ({@see self::permanentlyDeleteFormsUntil()})
     * @return array{deleted: int, done: bool} Form rows deleted; done is false while trashed forms are left
     * @throws InvalidArgumentException
     * @throws QueryExecutionException
     */
    public function emptyTrash(?callable $canDelete = null, ?float $deadline = null): array
    {
        $trashedIds = $this->getTrashedFormIds();

        if ($canDelete !== null) {
            $trashedIds = array_values(array_filter($trashedIds, $canDelete));
        }

        $result = $this->permanentlyDeleteFormsUntil($trashedIds, $deadline);

        return ['deleted' => $result['deleted'], 'done' => $result['remainingIds'] === []];
    }

    /**
     * @param list<int> $formIds
     * @return list<int> The given forms whose permanent delete has started and not finished yet
     * @throws QueryExecutionException
     */
    public function getIdsBeingDeleted(array $formIds): array
    {
        $formIds = $this->normalizeIds($formIds);

        return $formIds === [] ? [] : $this->deletionMarks->filterMarked($formIds);
    }

    /**
     * What is left once the entries are gone: confirmations → notifications → fields (and options)
     * → form rows. Entries go first through `EntryTrashManager`, so `ivyforms/entry/before_delete`
     * runs before their rows are removed. `FormService::deleteForms()` fires `ivyforms/form/before_delete`
     * per id.
     *
     * @param list<int> $formIds Forms whose entries are already deleted
     * @return int
     * @throws InvalidArgumentException
     * @throws QueryExecutionException
     */
    private function deleteFormRows(array $formIds): int
    {
        /**
         * Fires once every entry of the forms is deleted for good, right before the forms' own
         * rows go. Fires for each permanently deleted form, also one that had no entries. Forms are
         * deleted one by one, so the list holds one id per call.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - int[] $formIds IDs of the forms whose entries were deleted.
         */
        do_action('ivyforms/entry/deleted_by_form', $formIds);

        $this->confirmationService->deleteConfirmationsByFormIds($formIds);
        $this->notificationService->deleteNotificationsByFormIds($formIds);
        $this->fieldService->deleteFieldsByFormIds($formIds);

        $deleted = $this->formService->deleteForms($formIds);

        foreach ($formIds as $formId) {
            $this->deletionMarks->clear($formId);
        }

        return $deleted;
    }

    /**
     * @param array<mixed> $ids
     * @return list<int>
     */
    private function normalizeIds(array $ids): array
    {
        return TrashQueryHelper::normalizeIds($ids);
    }
}
