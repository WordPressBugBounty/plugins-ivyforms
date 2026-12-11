<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry;

use DateTimeImmutable;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Features\Features;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Repository\Entry\EntryRepositoryInterface;
use IvyForms\Repository\Form\FormRepositoryInterface;
use IvyForms\Services\Entry\Managers\EntryTrashManager;
use IvyForms\Services\Submission\SubmissionUploadCleaner;
use IvyForms\Services\Submission\UploadedFileDirectoryGuard;
use IvyForms\Services\Submission\UploadedFileStorageKey;
use IvyForms\ValueObjects\Form\PrivacySettings;

/**
 * Automatic deletion of old entries (form setting "Delete old entries automatically").
 *
 * An entry is old once its submission date is more than the form's number of days in the past.
 * Old entries are deleted for good on the same path as Delete permanently (uploaded files go
 * with them and `ivyforms/entry/before_delete` fires), whether the entry sits in Trash or not.
 * Save & Continue drafts are left alone: they expire on their own schedule. The setting of a
 * form in Trash still applies, so trashing a form does not keep its entries any longer.
 *
 * A run in a request that cannot remove uploaded files ({@see self::canRemoveUploadedFiles()})
 * deletes nothing, so entries do not go while their files would be left on disk. The form's
 * Privacy settings tell the admin when the last run was skipped ({@see self::SKIPPED_OPTION})
 * or could not delete that form's old entries ({@see self::FAILED_FORMS_OPTION}).
 */
class EntryRetentionService
{
    public const FEATURE_FLAG = PrivacySettings::FEATURE_FLAG;

    /** Daily WP-cron event. */
    public const CLEANUP_HOOK = 'ivyforms_delete_old_entries';

    /** Single WP-cron event that finishes a run the time budget cut short. */
    public const CONTINUE_HOOK = 'ivyforms_delete_old_entries_continue';

    /** Option holding the time of the last run that was skipped; absent after a run that was not. */
    public const SKIPPED_OPTION = 'ivyforms_delete_old_entries_skipped';

    /** Option holding the ids of the forms whose last deletion failed; absent while there are none. */
    public const FAILED_FORMS_OPTION = 'ivyforms_delete_old_entries_failed_forms';

    /** Option holding the time of the last run that failed as a whole (the forms could not be read). */
    public const RUN_FAILED_OPTION = 'ivyforms_delete_old_entries_run_failed';

    private FormRepositoryInterface $formRepository;
    private EntryRepositoryInterface $entryRepository;
    private EntryTrashManager $trashManager;

    public function __construct(
        FormRepositoryInterface $formRepository,
        EntryRepositoryInterface $entryRepository,
        EntryTrashManager $trashManager
    ) {
        $this->formRepository = $formRepository;
        $this->entryRepository = $entryRepository;
        $this->trashManager = $trashManager;
    }

    public static function isEnabled(): bool
    {
        return Features::enabled(self::FEATURE_FLAG);
    }

    /**
     * Delete the old entries of every form that has automatic deletion on.
     *
     * Starts no new batch once $deadline has passed, so one cron request stays short; the caller
     * runs it again until `done`. The first batch always runs, so every call makes progress.
     * A form whose deletion fails, in a query or in a listener of the delete hooks, is left for
     * the next run and the other forms still get their turn. The whole run is skipped while
     * uploaded files cannot be removed in this request.
     *
     * @param float|null $deadline {@see TrashQueryHelper::deleteDeadline()}; null deletes everything
     * @return array{deleted: int, done: bool} Entries deleted; done is false while old entries are left
     * @throws QueryExecutionException When the forms cannot be read
     */
    public function deleteOldEntries(?float $deadline = null): array
    {
        $daysByFormId = $this->getDeleteAfterDaysByFormId();
        delete_option(self::RUN_FAILED_OPTION);
        if ($daysByFormId === []) {
            // No form uses the feature any more, so there is nothing left to warn about.
            delete_option(self::SKIPPED_OPTION);
            delete_option(self::FAILED_FORMS_OPTION);

            return ['deleted' => 0, 'done' => true];
        }

        if (!self::canRemoveUploadedFiles()) {
            update_option(self::SKIPPED_OPTION, time(), false);
            self::log('this run: uploaded files cannot be removed in this request (Trash is off, or WP-CLI '
                . 'cannot locate private uploads; set IVYFORMS_PRIVATE_UPLOADS_DIR or run WP-Cron over HTTP).');

            return ['deleted' => 0, 'done' => true];
        }

        delete_option(self::SKIPPED_OPTION);

        $deleted = 0;
        $done = true;
        $isFirstForm = true;
        // A form leaves the list once a run gets through it, or once its automatic deletion is off.
        $failedFormIds = array_values(array_intersect(self::getFailedFormIds(), array_keys($daysByFormId)));
        // Forms that failed before go last, in the order of the list, which has the form that failed
        // last at its end: one that fails slowly must not use up the time of every continuation
        // before the forms after it, failed ones included, get a batch. It is still retried after them.
        $failedDaysByFormId = [];
        foreach ($failedFormIds as $failedFormId) {
            $failedDaysByFormId[$failedFormId] = $daysByFormId[$failedFormId];
        }
        $daysByFormId = array_diff_key($daysByFormId, $failedDaysByFormId) + $failedDaysByFormId;

        foreach ($daysByFormId as $formId => $days) {
            $result = $this->deleteOldEntriesOfForm($formId, $days, $deadline, $isFirstForm);
            $deleted += $result['deleted'];
            if (!$result['done']) {
                $done = false;
                break;
            }
            $failedFormIds = array_values(array_diff($failedFormIds, [$formId]));
            if ($result['failed']) {
                $failedFormIds[] = $formId;
            }
            $isFirstForm = false;
        }

        self::saveFailedFormIds($failedFormIds);

        return ['deleted' => $deleted, 'done' => $done];
    }

    /**
     * @param bool $firstBatchAlwaysRuns True for the first form of a run, whose first batch ignores the deadline
     * @return array{deleted: int, done: bool, failed: bool} done is false when the deadline stopped the
     *         form; failed is true when its old entries could not be read or deleted
     */
    private function deleteOldEntriesOfForm(int $formId, int $days, ?float $deadline, bool $firstBatchAlwaysRuns): array
    {
        $createdBefore = self::createdBefore($days);
        $deleted = 0;
        $checkDeadline = !$firstBatchAlwaysRuns;

        do {
            if ($checkDeadline && $deadline !== null && microtime(true) >= $deadline) {
                return ['deleted' => $deleted, 'done' => false, 'failed' => false];
            }
            $checkDeadline = true;

            try {
                $entryIds = $this->entryRepository->getSubmittedIdsCreatedBefore(
                    $formId,
                    $createdBefore,
                    TrashQueryHelper::ID_CHUNK_SIZE
                );
                $deletedInBatch = $this->trashManager->permanentlyDeleteEntries($entryIds);
            } catch (\Throwable $exception) {
                // Also what a listener of `ivyforms/entry/before_delete` throws: one form
                // must not keep the forms after it from being cleaned up.
                self::log("form {$formId}: " . $exception->getMessage());

                return ['deleted' => $deleted, 'done' => true, 'failed' => true];
            }

            // Old entries that stay would come back as the same ids, so the form ends here.
            if ($entryIds !== [] && $deletedInBatch === 0) {
                self::log("form {$formId}: its old entries could not be deleted");

                return ['deleted' => $deleted, 'done' => true, 'failed' => true];
            }

            $deleted += $deletedInBatch;
            // A full batch means more may be left.
            $mayHaveMore = count($entryIds) === TrashQueryHelper::ID_CHUNK_SIZE;
        } while ($mayHaveMore);

        return ['deleted' => $deleted, 'done' => true, 'failed' => false];
    }

    /**
     * Forms whose old entries the last run could not delete.
     *
     * @return list<int>
     */
    public static function getFailedFormIds(): array
    {
        $stored = get_option(self::FAILED_FORMS_OPTION, []);

        return is_array($stored) ? array_values(array_filter(array_map('intval', $stored))) : [];
    }

    /**
     * @param list<int> $formIds
     */
    private static function saveFailedFormIds(array $formIds): void
    {
        if ($formIds === []) {
            delete_option(self::FAILED_FORMS_OPTION);

            return;
        }

        if ($formIds !== self::getFailedFormIds()) {
            update_option(self::FAILED_FORMS_OPTION, $formIds, false);
        }
    }

    /**
     * Whether Delete permanently removes an entry's uploaded files in this request: it does so
     * only while Trash is on ({@see SubmissionUploadCleaner}), and it has to find the private
     * storage that file-upload fields use while file access permissions are on. With them off
     * the cleaner no longer looks in private storage, so a site that ever stored uploads there
     * keeps its entries until they are back on.
     */
    public static function canRemoveUploadedFiles(): bool
    {
        if (!TrashQueryHelper::isTrashEnabled()) {
            return false;
        }

        if (!UploadedFileAccessFeature::isEnabled()) {
            return !UploadedFileStorageKey::hasKey();
        }

        return UploadedFileDirectoryGuard::canLocateStorage();
    }

    /**
     * What the form builder's Privacy settings need, under the `oldEntriesDeletion` key of the
     * admin script data; nothing while the feature is off. The day limits come from here so
     * the builder keeps no second copy of them.
     *
     * @return array<string, array<string, int|bool|list<int>>>
     */
    public static function adminScriptData(): array
    {
        if (!self::isEnabled()) {
            return [];
        }

        return [
            'oldEntriesDeletion' => [
                'minDays'        => PrivacySettings::MIN_DELETE_AFTER_DAYS,
                'maxDays'        => PrivacySettings::MAX_DELETE_AFTER_DAYS,
                'defaultDays'    => PrivacySettings::DEFAULT_DELETE_AFTER_DAYS,
                'lastRunSkipped' => (bool) get_option(self::SKIPPED_OPTION, false),
                'lastRunFailed'  => (bool) get_option(self::RUN_FAILED_OPTION, false),
                'failedFormIds'  => self::getFailedFormIds(),
            ],
        ];
    }

    /**
     * Forms with automatic deletion on, mapped to their number of days.
     *
     * @return array<int, int> formId => days
     * @throws QueryExecutionException
     */
    public function getDeleteAfterDaysByFormId(): array
    {
        // The exact text json_encode() writes for the setting when it is on.
        $settingsByFormId = $this->formRepository->getSettingsContaining(
            '"' . PrivacySettings::KEY_DELETE_OLD_ENTRIES . '":true'
        );

        $daysByFormId = [];
        foreach ($settingsByFormId as $formId => $settingsJson) {
            $settings = json_decode($settingsJson, true);
            $privacySettings = new PrivacySettings(
                is_array($settings) && is_array($settings['privacySettings'] ?? null)
                    ? $settings['privacySettings']
                    : null
            );
            if ($privacySettings->isDeleteOldEntries()) {
                $daysByFormId[$formId] = $privacySettings->getDeleteOldEntriesAfterDays();
            }
        }

        return $daysByFormId;
    }

    /**
     * The moment $days days ago, in whichever of site time and UTC is earlier. Submissions store
     * `dateCreated` in UTC and drafts submitted later in site time, so the earlier cutoff never
     * deletes an entry before its period ends; one stored in the other clock can stay up to the
     * site's UTC offset longer.
     *
     * @return string MySQL DATETIME; entries created before it are old
     */
    public static function createdBefore(int $days): string
    {
        $now = (int) current_time('timestamp', true);
        $cutoff = $now - $days * DAY_IN_SECONDS;

        return min(gmdate('Y-m-d H:i:s', $cutoff), self::earliestSiteTime($cutoff, $now));
    }

    /**
     * The earliest site time the clock shows from $from to $to. It is the site time at $from,
     * with the offset of that moment (daylight saving), unless the clock goes back after it:
     * the site times of the hour after that change come before the ones of the hour before it.
     */
    private static function earliestSiteTime(int $from, int $to): string
    {
        $timezone = wp_timezone();
        // The first item is $from itself; a fixed UTC offset has no transitions.
        $moments = $timezone->getTransitions($from, $to) ?: [['ts' => $from]];

        return min(array_map(
            static function (array $moment) use ($timezone): string {
                return (new DateTimeImmutable('@' . $moment['ts']))
                    ->setTimezone($timezone)
                    ->format('Y-m-d H:i:s');
            },
            $moments
        ));
    }

    private static function log(string $message): void
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('IvyForms: automatic deletion of old entries skipped ' . $message);
        }
    }
}
