<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Security\Akismet;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Factory\Entry\EntryFactory;
use IvyForms\Repository\Entry\EntryRepository;
use IvyForms\Repository\Entry\SpamEntryRepositoryInterface;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Field\FieldService;
use IvyForms\Services\Form\FormService;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Changes the status of entries and tells Akismet when an entry moves into or out of spam
 * ("Mark as spam" reports spam, "Not spam" reports ham).
 *
 * The status change never waits on Akismet being right: a failed or skipped report is logged and
 * the entry still moves.
 */
class AkismetReportService
{
    /** Most entries one request may mark as spam: each one is reported to Akismet. */
    public const MAX_ENTRIES = 200;

    /** Seconds one request may spend reporting to Akismet; later entries are not reported. */
    private const REPORT_DEADLINE = 20;

    private EntryService $entryService;
    private SpamEntryRepositoryInterface $spamEntryRepository;
    private AkismetSettingsStore $akismetSettingsStore;
    private AkismetCommentBuilder $akismetCommentBuilder;
    private AkismetApiClient $akismetApiClient;
    private FormService $formService;
    private FieldService $fieldService;

    /** @var array<int, array{form: object, fields: array<int, object>}|null> */
    private array $formContextCache = [];

    public function __construct(
        EntryService $entryService,
        SpamEntryRepositoryInterface $spamEntryRepository,
        AkismetSettingsStore $akismetSettingsStore,
        AkismetCommentBuilder $akismetCommentBuilder,
        AkismetApiClient $akismetApiClient,
        FormService $formService,
        FieldService $fieldService
    ) {
        $this->entryService = $entryService;
        $this->spamEntryRepository = $spamEntryRepository;
        $this->akismetSettingsStore = $akismetSettingsStore;
        $this->akismetCommentBuilder = $akismetCommentBuilder;
        $this->akismetApiClient = $akismetApiClient;
        $this->formService = $formService;
        $this->fieldService = $fieldService;
    }

    /**
     * The bulk entry route. Any column but the status, and every column while the Akismet release
     * flag is off, is the plain bulk update it has always been: no cap, nothing reported.
     *
     * @param mixed $value
     * @param int[] $entryIds
     *
     * @return array{reported?: int, notReported?: int} The report counts of a status change made
     *     while Akismet is on; empty otherwise.
     *
     * @throws InvalidArgumentException
     */
    public function bulkUpdateColumn(string $column, $value, array $entryIds): array
    {
        if ($column !== EntryRepository::COLUMN_STATUS || !AkismetSettingsStore::isFeatureEnabled()) {
            $this->entryService->getEntryManager()->bulkUpdateColumn($column, $value, $entryIds);

            return [];
        }

        $statusChange = $this->changeStatus($entryIds, (string) $value);

        return ['reported' => $statusChange['reported'], 'notReported' => $statusChange['notReported']];
    }

    /**
     * The single entry status route. While the Akismet release flag is off it is the plain status
     * update it has always been; on, an entry that moves into or out of spam is also reported.
     *
     * @param string $status An entry status, already through `Sanitizer::sanitizeEntryStatus()`.
     *
     * @throws NotFoundException When the entry is in Trash.
     * @throws QueryExecutionException
     */
    public function updateEntryStatus(int $entryId, string $status): void
    {
        $entryManager = $this->entryService->getEntryManager();
        if (!AkismetSettingsStore::isFeatureEnabled()) {
            $entryManager->updateEntryStatus($entryId, $status);

            return;
        }

        $reportRows = $this->spamEntryRepository->findReportRows([$entryId]);
        if ($status === Entry::STATUS_SPAM && self::submittedRows($reportRows) === []) {
            return;
        }

        $entryManager->updateEntryStatus($entryId, $status);
        $this->reportChangedEntries($reportRows, $status);
    }

    /**
     * Set the status of the entries and report those that moved into or out of spam. Only for a
     * site with the Akismet release flag on.
     *
     * Marking as spam takes a bounded batch: every entry is reported one by one. Other statuses
     * take any number; entries that leave spam are reported until the time budget runs out.
     *
     * @param int[] $entryIds
     * @param string $status An entry status, already through `Sanitizer::sanitizeEntryStatus()`.
     *
     * @return array{updated: int, reported: int, notReported: int} `notReported` counts entries
     *     that changed sides but could not be reported (no valid key, Akismet failed, or the
     *     request ran out of time).
     *
     * @throws InvalidArgumentException
     */
    public function changeStatus(array $entryIds, string $status): array
    {
        $entryIds = array_values(array_unique(array_filter(array_map('intval', $entryIds))));
        if ($entryIds === []) {
            throw new InvalidArgumentException(
                BackendStrings::getExceptionStrings()['invalid_or_missing_ids']
            );
        }

        if ($status === Entry::STATUS_SPAM && count($entryIds) > self::MAX_ENTRIES) {
            throw new InvalidArgumentException(sprintf(
                BackendStrings::getExceptionStrings()['akismet_spam_batch_limit'],
                self::MAX_ENTRIES
            ));
        }

        $reportRows = $this->spamEntryRepository->findReportRows($entryIds);
        if ($status === Entry::STATUS_SPAM) {
            // Drafts and add-on partial entries are not submissions: they never become spam.
            $reportRows = self::submittedRows($reportRows);
            $entryIds = array_keys($reportRows);
            if ($entryIds === []) {
                return ['updated' => 0, 'reported' => 0, 'notReported' => 0];
            }
        }

        $updated = (int) $this->entryService->getEntryManager()->bulkUpdateColumn(
            EntryRepository::COLUMN_STATUS,
            $status,
            $entryIds
        );
        $reportCounts = $this->reportChangedEntries($reportRows, $status);

        return ['updated' => $updated] + $reportCounts;
    }

    /**
     * @param array<int, array<string, mixed>> $reportRows
     *
     * @return array<int, array<string, mixed>>
     */
    private static function submittedRows(array $reportRows): array
    {
        return array_filter(
            $reportRows,
            static function (array $reportRow): bool {
                return $reportRow['lifecycleStatus'] === Entry::LIFECYCLE_SUBMITTED;
            }
        );
    }

    /**
     * @param array<int, array<string, mixed>> $reportRows Entry rows as they were before the change.
     *
     * @return array{reported: int, notReported: int}
     */
    private function reportChangedEntries(array $reportRows, string $newStatus): array
    {
        $counts = ['reported' => 0, 'notReported' => 0];
        $deadline = microtime(true) + self::REPORT_DEADLINE;
        $apiKey = $this->akismetSettingsStore->isUsable() ? $this->akismetSettingsStore->getApiKey() : '';

        foreach ($reportRows as $reportRow) {
            $wasSpam = $reportRow['status'] === Entry::STATUS_SPAM;
            if ($wasSpam === ($newStatus === Entry::STATUS_SPAM)) {
                continue;
            }

            $secondsLeft = (int) floor($deadline - microtime(true));
            $reported = $apiKey !== '' && $secondsLeft >= 1 && $this->report(
                $apiKey,
                $reportRow,
                $wasSpam ? AkismetCommentBuilder::ACTION_SUBMIT_HAM : AkismetCommentBuilder::ACTION_SUBMIT_SPAM,
                min(AkismetApiClient::REPORT_TIMEOUT, $secondsLeft)
            );

            $counts[$reported ? 'reported' : 'notReported']++;
        }

        return $counts;
    }

    /**
     * @param array<string, mixed> $reportRow
     */
    private function report(string $apiKey, array $reportRow, string $action, int $timeout): bool
    {
        try {
            // The stored body is replayed as it was checked; only an entry without one is rebuilt.
            $commentFields = is_array($reportRow['akismetRequest'])
                ? $this->akismetCommentBuilder->normalizeCommentFields($reportRow['akismetRequest'])
                : $this->rebuildCommentFields($reportRow, $action);

            if ($commentFields === []) {
                return false;
            }

            return $action === AkismetCommentBuilder::ACTION_SUBMIT_SPAM
                ? $this->akismetApiClient->submitSpam($apiKey, $commentFields, $timeout)
                : $this->akismetApiClient->submitHam($apiKey, $commentFields, $timeout);
        } catch (\Throwable $exception) {
            error_log(sprintf(
                '[IvyForms] Akismet %s for entry %d failed: %s',
                $action,
                (int) $reportRow['id'],
                $exception->getMessage()
            ));

            return false;
        }
    }

    /**
     * @param array<string, mixed> $reportRow
     *
     * @return array<string, string> Empty when the entry's form no longer exists.
     */
    private function rebuildCommentFields(array $reportRow, string $action): array
    {
        $formContext = $this->getFormContext((int) $reportRow['formId']);
        if ($formContext === null) {
            return [];
        }

        return $this->akismetCommentBuilder->buildForEntry(
            $formContext['form'],
            $formContext['fields'],
            EntryFactory::create($reportRow),
            $this->spamEntryRepository->findFieldValues((int) $reportRow['id']),
            $action
        );
    }

    /**
     * @return array{form: object, fields: array<int, object>}|null
     */
    private function getFormContext(int $formId): ?array
    {
        if (array_key_exists($formId, $this->formContextCache)) {
            return $this->formContextCache[$formId];
        }

        $this->formContextCache[$formId] = null;
        try {
            $this->formContextCache[$formId] = [
                'form'   => $this->formService->getFormById($formId),
                'fields' => $this->fieldService->getAllFields($formId) ?? [],
            ];
        } catch (\Throwable $exception) {
            error_log('[IvyForms] Akismet report: form ' . $formId . ' could not be loaded.');
        }

        return $this->formContextCache[$formId];
    }
}
