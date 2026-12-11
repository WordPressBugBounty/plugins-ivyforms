<?php

namespace IvyForms\Repository\EntryNote;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Entity\EntryNote\EntryNote;
use IvyForms\Factory\EntryNote\EntryNoteFactory;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Notes only need these three queries, so this class does not extend AbstractRepository.
 */
class EntryNoteRepository implements EntryNoteRepositoryInterface
{
    /** @var string */
    private string $table;

    /** @var mixed */
    private $wpdb;

    public function __construct(string $table)
    {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table = $table;
    }

    /**
     * @return array<EntryNote>
     * @throws QueryExecutionException
     */
    public function getAllByEntryId(int $entryId): array
    {
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table} WHERE entryId = %d ORDER BY id ASC",
                [$entryId]
            ),
            ARRAY_A
        );

        // get_results() returns [] for both "no rows" and query failure.
        if (!is_array($rows) || $this->wpdb->last_error !== '') {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        return array_map([EntryNoteFactory::class, 'create'], $rows);
    }

    /**
     * @throws QueryExecutionException
     */
    public function add(EntryNote $entity): int
    {
        $result = $this->wpdb->insert(
            $this->table,
            [
                'entryId'     => $entity->getEntryId(),
                'type'        => $entity->getType(),
                'content'     => $entity->getContent() !== [] ? wp_json_encode($entity->getContent()) : null,
                'userId'      => $entity->getUserId(),
                'dateCreated' => $entity->getDateCreated(),
            ],
            ['%d', '%s', '%s', '%d', '%s']
        );

        if ($result === false) {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_to_add_data'] . __CLASS__
            );
        }

        return (int) $this->wpdb->insert_id;
    }

    /**
     * @param int[] $entryIds
     * @throws QueryExecutionException
     */
    public function deleteByEntryIds(array $entryIds): int
    {
        $entryIds = array_values(array_filter(array_map('intval', $entryIds)));
        if ($entryIds === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($entryIds), '%d'));
        $result = $this->wpdb->query(
            $this->wpdb->prepare("DELETE FROM {$this->table} WHERE entryId IN ($placeholders)", ...$entryIds)
        );

        if ($result === false) {
            throw new QueryExecutionException(
                sprintf(
                    BackendStrings::getExceptionStrings()['failed_delete_by_foreign_keys'],
                    implode(', ', $entryIds),
                    $this->table
                )
            );
        }

        return (int) $result;
    }
}
