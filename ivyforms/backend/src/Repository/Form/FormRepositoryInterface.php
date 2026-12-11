<?php

namespace IvyForms\Repository\Form;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

use IvyForms\Repository\BaseRepositoryInterface;

interface FormRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Update for a save that leaves the privacy settings alone: they are read from the row in the
     * same transaction as the write, so a save that changed them meanwhile is not undone by an
     * older copy. The entity gets the settings written.
     *
     * @throws \IvyForms\Common\Exceptions\QueryExecutionException
     */
    public function updateKeepingPrivacySettings(int $id, object $entity): bool;

    /**
     * Check if an active (non-trashed) form exists in the database.
     *
     * @param int $formId
     * @return bool
     */
    public function exists(int $formId): bool;

    /**
     * Stamp or clear the Trash timestamp on the given forms.
     *
     * @param list<int> $formIds
     * @param string|null $dateTrashed MySQL DATETIME, or null to restore.
     * @return list<int> IDs whose trash state changed.
     */
    public function setDateTrashed(array $formIds, ?string $dateTrashed): array;

    /**
     * @return list<int> IDs of every form currently in Trash.
     */
    public function getTrashedIds(): array;

    /**
     * @param list<int> $formIds
     * @return list<int> The given forms that sit in Trash; none while Trash is off.
     */
    public function filterTrashedIds(array $formIds): array;

    /**
     * @param list<int> $formIds
     * @return list<int> Subset of $formIds that exist in the database.
     */
    public function filterExistingIds(array $formIds): array;

    /**
     * @return list<int>
     */
    public function getAllIds(): array;

    /**
     * @return list<array{id:int, name:string}>
     */
    public function getIdNamePairs(): array;

    /**
     * @param list<int> $formIds
     * @return array<int, string> Map of form id => name.
     */
    public function getNamesByIds(array $formIds): array;

    /**
     * @param int $formId
     * @param string $value
     *
     * @return bool
     */
    public function updateFormStarred(int $formId, string $value): bool;

    /**
     * @param int $formId
     * @param string $value
     *
     * @return bool
     */
    public function updateFormStatus(int $formId, string $value): bool;

    /**
     * Get the count of form filters.
     *
     * Counts respect the date range and visible form ids, and ignore the
     * published/starred facet filters so each option stays comparable.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, int>
     */
    public function getFilterCount(?array $params = null): array;

    /**
     * Get the earliest form creation timestamp.
     *
     * @return string|null DATETIME as stored in the database
     */
    public function getEarliestCreatedAt(): ?string;

    /**
     * Raw settings JSON of every form whose settings column contains the given text, trashed
     * forms included. A text match only narrows the rows down; the caller decodes the settings.
     *
     * @param string $settingsFragment Text to look for, e.g. `"deleteOldEntries":true`
     * @return array<int, string> formId => settings JSON
     */
    public function getSettingsContaining(string $settingsFragment): array;
}
