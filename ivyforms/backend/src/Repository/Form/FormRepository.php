<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Repository\Form;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\FormPageHelper;
use IvyForms\Common\Helpers\FormPersistenceHelper;
use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Entity\Form\Form;
use IvyForms\Factory\Form\FormFactory;
use IvyForms\Repository\AbstractRepository;
use IvyForms\Repository\DateRangeQueryFilter;
use IvyForms\Repository\VisibleFormIdsQueryFilter;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Form persistence, including the Trash (soft delete) column. Every read site that must not
 * see trashed forms filters on `dateTrashed IS NULL` here, so the guards live in one place.
 */
class FormRepository extends AbstractRepository implements FormRepositoryInterface
{
    public const FACTORY = FormFactory::class;

    // Column constants
    public const COLUMN_STARRED = 'starred';

    public const COLUMN_DATE_CREATED = 'dateCreated';

    public const COLUMN_DATE_TRASHED = TrashQueryHelper::COLUMN;

    /**
     * Column the date-range filter binds to for the current search (see buildWhereClauses()).
     */
    private string $dateColumn = self::COLUMN_DATE_CREATED;

    /**
     * Add form to the database
     *
     * @param Form $entity
     *
     * @return int
     *
     * @throws QueryExecutionException
     */
    public function add($entity): int
    {
        $data = $entity->toArray();

        if (!empty($data['fields']) && !empty($data['pages'])) {
            $fieldsByPage = FormPageHelper::groupFieldsByPageId($data['fields']);
            $data['pages'] = FormPageHelper::assignFieldsToPages($data['pages'], $fieldsByPage);
        }

        $result = $this->wpdb->insert(
            $this->table,
            FormPersistenceHelper::buildInsertRow($data),
            ['%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s']
        );

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_to_add_data'] . __CLASS__
            );
        }

        return $this->wpdb->insert_id;
    }

    /**
     * Update form in the database
     *
     * @param int  $id
     * @param Form $entity
     *
     * @return bool
     *
     * @throws QueryExecutionException
     */
    public function update(int $id, $entity): bool
    {
        $data = $entity->toArray();

        if (!empty($data['fields']) && !empty($data['pages'])) {
            $fieldsByPage = FormPageHelper::groupFieldsByPageId($data['fields']);
            $data['pages'] = FormPageHelper::assignFieldsToPages($data['pages'], $fieldsByPage);
        }

        $result = $this->wpdb->update(
            $this->table,
            FormPersistenceHelper::buildUpdateRow($data),
            ['id' => $id],
            ['%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s'],
            ['%d']
        );

        if ($result === false) {
            throw new QueryExecutionException(BackendStrings::getAllFormsStrings()['unable_to_save_data'] . __CLASS__);
        }

        return $result;
    }

    /**
     * Update the form starred value by ID.
     *
     * @param int $id
     * @param string  $value
     *
     * @return bool
     * @throws QueryExecutionException
     */
    public function updateFormStarred(int $id, string $value): bool
    {
        // Update the starred column in the database
        $result = $this->wpdb->update(
            $this->table,
            ['starred' => $value],
            ['id' => $id],
            ['%d'],
            ['%d']
        );

        if ($result === false) {
            throw new QueryExecutionException(BackendStrings::getAllFormsStrings()['unable_to_save_data'] . __CLASS__);
        }

        return $result;
    }

    /**
     * Update the published status of a form by ID.
     *
     * @param int $formId
     * @param string $value
     *
     * @return bool
     * @throws QueryExecutionException
     */
    public function updateFormStatus(int $formId, string $value): bool
    {
        // Update the published column in the database
        $result = $this->wpdb->update(
            $this->table,
            ['published' => $value],
            ['id' => $formId],
            ['%d'],
            ['%d']
        );

        if ($result === false) {
            throw new QueryExecutionException(BackendStrings::getAllFormsStrings()['unable_to_save_data'] . __CLASS__);
        }

        return $result;
    }

    /**
     * Get the count of filters for the filter dropdown.
     *
     * Published/starred counts cover active forms only, so trashing a form moves it
     * from those badges into `trashCount` instead of silently shrinking them.
     *
     * @param array<string, mixed>|null $params
     * @return array<string, int>
     * @throws QueryExecutionException
     */
    public function getFilterCount(?array $params = null): array
    {
        $queryParams = [];
        $whereClauses = [];
        VisibleFormIdsQueryFilter::apply($params, $whereClauses, $queryParams, 'id');

        $where = $whereClauses === [] ? '' : 'WHERE ' . implode(' AND ', $whereClauses);
        // Columns are named explicitly: search() may have switched getDateColumn() to dateTrashed.
        $columns = TrashQueryHelper::filterCountColumns(
            [
                'publishedTrueCount'  => 'published = 1',
                'publishedFalseCount' => 'published = 0',
                'starredTrueCount'    => 'starred = 1',
                'starredFalseCount'   => 'starred = 0',
            ],
            self::COLUMN_DATE_TRASHED,
            self::COLUMN_DATE_CREATED,
            DateRangeQueryFilter::fromParams($params)
        );
        $sql = "SELECT
            {$columns['sql']}
        FROM {$this->table} {$where}";

        $queryParams = array_merge($columns['params'], $queryParams);
        $sqlToRun = $sql;
        if ($queryParams !== []) {
            $sqlToRun = $this->wpdb->prepare($sql, ...$queryParams);
        }
        $result = $this->wpdb->get_row($sqlToRun, ARRAY_A);
        if ($result === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_search_entries'] . __CLASS__
            );
        }
        return array_map('intval', $result ?: [
            'publishedTrueCount' => 0,
            'publishedFalseCount' => 0,
            'starredTrueCount' => 0,
            'starredFalseCount' => 0,
            'trashCount' => 0,
        ]);
    }

    /**
     * getAll() returns active forms only; Trash is reached through `search()` with `filters.trashed = 1`.
     *
     * @return string
     */
    protected function getAllScopeClause(): string
    {
        return ' WHERE ' . TrashQueryHelper::activeClause(self::COLUMN_DATE_TRASHED);
    }

    /**
     * Bulk star/publish skips trashed forms: they keep the state they get back on Restore.
     *
     * @return string
     */
    protected function bulkUpdateScopeClause(): string
    {
        return ' AND ' . TrashQueryHelper::activeClause(self::COLUMN_DATE_TRASHED);
    }

    /**
     * @param list<int> $formIds
     * @param string|null $dateTrashed
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function setDateTrashed(array $formIds, ?string $dateTrashed): array
    {
        return TrashQueryHelper::setDateTrashed(
            $this->wpdb,
            $this->table,
            TrashQueryHelper::normalizeIds($formIds),
            $dateTrashed
        );
    }

    /**
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function getTrashedIds(): array
    {
        return TrashQueryHelper::fetchIds(
            $this->wpdb,
            "SELECT id FROM {$this->table} WHERE "
            . TrashQueryHelper::trashedClause(self::COLUMN_DATE_TRASHED) . ' ORDER BY id ASC'
        );
    }

    /**
     * @param list<int> $formIds
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function filterTrashedIds(array $formIds): array
    {
        return TrashQueryHelper::filterTrashedIds(
            $this->wpdb,
            $this->table,
            TrashQueryHelper::normalizeIds($formIds)
        );
    }

    /**
     * Check if an active form exists by its ID. A trashed form reads as missing so that
     * preview, `IvyFormsAPI::formExists()` and `getForm()` agree with each other.
     *
     * @param int $formId
     *
     * @return bool
     * @throws QueryExecutionException
     */
    public function exists(int $formId): bool
    {
        $query = $this->wpdb->prepare(
            "SELECT COUNT(*) FROM " . $this->table . " WHERE id = %d AND "
            . TrashQueryHelper::activeClause(self::COLUMN_DATE_TRASHED),
            $formId
        );
        $count = $this->wpdb->get_var($query);
        if ($count === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }
        return (int)$count > 0;
    }

    /**
     * @param list<int> $formIds
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function filterExistingIds(array $formIds): array
    {
        $formIds = array_values(array_unique(array_filter(
            array_map('intval', $formIds),
            static function (int $id): bool {
                return $id > 0;
            }
        )));

        if ($formIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($formIds), '%d'));
        $query        = $this->wpdb->prepare(
            "SELECT id FROM {$this->table} WHERE id IN ({$placeholders})",
            ...$formIds
        );
        $rows = $this->wpdb->get_col($query);
        if ($rows === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        return array_map('intval', $rows);
    }

    /**
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function getAllIds(): array
    {
        $rows = $this->wpdb->get_col("SELECT id FROM {$this->table} ORDER BY id ASC");
        if ($rows === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        return array_map('intval', $rows);
    }

    /**
     * @return list<array{id:int, name:string}>
     * @throws QueryExecutionException
     */
    public function getIdNamePairs(): array
    {
        $rows = $this->wpdb->get_results(
            "SELECT id, name FROM {$this->table} WHERE "
            . TrashQueryHelper::activeClause(self::COLUMN_DATE_TRASHED) . ' ORDER BY name ASC',
            ARRAY_A
        );
        if ($rows === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        $pairs = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['name'])) {
                continue;
            }
            $pairs[] = [
                'id'   => (int) $row['id'],
                'name' => (string) $row['name'],
            ];
        }

        return $pairs;
    }

    /**
     * @param list<int> $formIds
     * @return array<int, string>
     * @throws QueryExecutionException
     */
    public function getNamesByIds(array $formIds): array
    {
        $formIds = array_values(array_unique(array_filter(
            array_map('intval', $formIds),
            static function (int $id): bool {
                return $id > 0;
            }
        )));

        if ($formIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($formIds), '%d'));
        $query        = $this->wpdb->prepare(
            "SELECT id, name FROM {$this->table} WHERE id IN ({$placeholders})",
            ...$formIds
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);
        if ($rows === null) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        $names = [];
        foreach ($rows as $row) {
            if (!isset($row['id'], $row['name'])) {
                continue;
            }
            $names[(int) $row['id']] = (string) $row['name'];
        }

        return $names;
    }

    /**
     * Get the earliest form creation timestamp.
     *
     * @return string|null
     * @throws QueryExecutionException
     */
    public function getEarliestCreatedAt(): ?string
    {
        $column = self::COLUMN_DATE_CREATED;
        $result = $this->wpdb->get_var(
            "SELECT MIN(`{$column}`) FROM {$this->table} WHERE `{$column}` IS NOT NULL"
        );

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_search_entries'] . __CLASS__
            );
        }

        if ($result === null || $result === '') {
            return null;
        }

        return (string) $result;
    }

    /**
     * @param array<string, mixed>|null $params
     * @param array<int, string> $whereClauses
     * @param array<int|string, mixed> $queryParams
     */
    protected function addFilterClauses(?array $params, array &$whereClauses, array &$queryParams): void
    {
        parent::addFilterClauses($params, $whereClauses, $queryParams);

        // `trashed` is not a filterable column (the generic loop cannot express IS NULL),
        // so the list is always split here: Trash view or active view, never both.
        $whereClauses[] = TrashQueryHelper::visibilityClause(self::COLUMN_DATE_TRASHED, $params);

        VisibleFormIdsQueryFilter::apply($params, $whereClauses, $queryParams, 'id');
    }

    /**
     * In the Trash view the date range filters by the day the form was trashed; the parent
     * only hands `addDateRangeClauses()` the range, so the column is resolved up front.
     *
     * @param array<string, mixed>|null $params
     * @param array<int|string, mixed> $queryParams
     * @return string
     */
    protected function buildWhereClauses(?array $params, array &$queryParams): string
    {
        $this->dateColumn = TrashQueryHelper::dateFilterColumn(
            self::COLUMN_DATE_TRASHED,
            self::COLUMN_DATE_CREATED,
            $params
        );

        return parent::buildWhereClauses($params, $queryParams);
    }

    /**
     * Get searchable columns
     *
     * @return array<string>
     */
    protected function getSearchableColumns(): array
    {
        return ['name', 'author', 'description'];
    }

    /**
     * Get filterable columns
     *
     * @return array<string>
     */
    protected function getFilterableColumns(): array
    {
        return ['starred', 'published'];
    }

    /**
     * Get sortable columns
     *
     * @return array<string>
     */
    protected function getSortableColumns(): array
    {
        return ['id', 'name', 'author', 'dateCreated'];
    }

    /**
     * Get the date column
     *
     * @return string
     */
    protected function getDateColumn(): string
    {
        return $this->dateColumn;
    }

    /**
     * Get allowed columns for bulk update operations.
     *
     * @return string[]
     */
    protected function getAllowedBulkUpdateColumns(): array
    {
        return [
            self::COLUMN_STARRED,
        ];
    }
}
