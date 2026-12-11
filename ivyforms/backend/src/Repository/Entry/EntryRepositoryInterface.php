<?php

namespace IvyForms\Repository\Entry;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use IvyForms\Repository\BaseRepositoryInterface;

interface EntryRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Check if an entry exists in the database.
     *
     * @param int $entryId
     * @return bool
     */
    public function exists(int $entryId): bool;

    /**
     * Get the count of entries for a specific form.
     *
     * @param int $formId
     * @return int
     */
    public function getCountByFormId(int $formId): int;

    /**
     * Get the count of entries for multiple form IDs.
     *
     * @param int[] $formIds
     * @return array<int, int> formId => count
     */
    public function getEntryCountByFormIds(array $formIds): array;

    /**
     * Get the count of entries for the filter dropdown.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, int>
     */
    public function getFilterCount(?array $params = null): array;

    /**
     * Update the starred status of an entry.
     *
     * @param int $entryId
     * @param bool $value
     * @return void
     */
    public function updateEntryStarred(int $entryId, bool $value): void;

    /**
     * Update the status of an entry.
     *
     * @param int $entryId
     * @param string $status
     * @return void
     */
    public function updateEntryStatus(int $entryId, string $status): void;

    /**
     * Get the entries with their fields based on search parameters.
     *
     * @param array<int, array<string, mixed>> $entries
     * @return array<mixed>
     */
    public function getEntryFields(array $entries): array;

    /**
     * Resolve owning form IDs for the given entry IDs in a single query.
     *
     * @param int[] $entryIds
     * @return array<int, int> entryId => formId
     */
    public function getFormIdsByEntryIds(array $entryIds): array;

    /**
     * Draft, submitted and expiring-soon totals for the lifecycle filter.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, mixed> `draftCount`, `submittedCount`, `expiringSoonCount`, `lifecycleCounts`
     */
    public function getLifecycleCounts(?array $params = null): array;

    /**
     * Stamp or clear `dateTrashed` for the given entries.
     *
     * @param list<int> $entryIds
     * @param string|null $dateTrashed `null` restores the entries
     * @return list<int> IDs whose trash state changed
     */
    public function setDateTrashed(array $entryIds, ?string $dateTrashed): array;

    /**
     * IDs of individually trashed entries whose form is still active — the same rows the
     * entries Trash view lists. Entries of a trashed form travel with the form instead.
     *
     * @param int $formId Limit to one form, as the entries list does when filtered by form; 0 for every form
     * @return list<int>
     */
    public function getTrashedIds(int $formId = 0): array;

    /**
     * @param list<int> $entryIds
     * @return list<int> The given entries that sit in Trash; none while Trash is off
     */
    public function filterTrashedIds(array $entryIds): array;

    /**
     * IDs of the submitted entries of a form that are not in Trash: the rows the entries list
     * shows for that form without a lifecycle filter. Drafts are left out.
     *
     * @param int $formId
     * @return list<int>
     */
    public function getActiveSubmittedIdsByFormId(int $formId): array;

    /**
     * IDs of every entry on the given forms, including individually trashed ones.
     * Permanent form deletion removes those rows; list queries hide them.
     *
     * @param list<int> $formIds
     * @return list<int>
     */
    public function getIdsByFormIds(array $formIds): array;

    /**
     * IDs of the submitted entries of a form created before the given moment, oldest first,
     * whether they sit in Trash or not. Drafts are left out: they expire on their own schedule.
     *
     * @param int $formId
     * @param string $createdBefore MySQL DATETIME in site time, like `dateCreated`
     * @param int $limit Highest number of IDs returned
     * @return list<int>
     */
    public function getSubmittedIdsCreatedBefore(int $formId, string $createdBefore, int $limit): array;

    /**
     * IDs of the submitted entries, in Trash or not, whose value in one of the given fields is
     * $value, ignoring case and surrounding spaces; oldest first. Drafts are left out.
     *
     * @param list<int> $fieldIds
     * @param string $value
     * @param int $limit Highest number of IDs returned
     * @param int $offset Number of matching entries skipped
     * @return list<int>
     */
    public function getSubmittedIdsByFieldValue(array $fieldIds, string $value, int $limit, int $offset = 0): array;
}
