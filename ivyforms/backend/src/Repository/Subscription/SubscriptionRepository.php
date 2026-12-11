<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Repository\Subscription;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Entity\Subscription\Subscription;
use IvyForms\Factory\Subscription\SubscriptionFactory;
use IvyForms\Repository\AbstractRepository;
use IvyForms\Services\Translations\BackendStrings;

class SubscriptionRepository extends AbstractRepository implements SubscriptionRepositoryInterface
{
    public const FACTORY = SubscriptionFactory::class;

    /** Columns written on insert, with their formats; `id` and the dates are set here. */
    private const INSERT_FORMATS = [
        'formId'                => '%d',
        'entryId'               => '%d',
        'gateway'               => '%s',
        'gatewaySubscriptionId' => '%s',
        'gatewayCustomerId'     => '%s',
        'planName'              => '%s',
        'billingInterval'       => '%s',
        'amount'                => '%d',
        'currency'              => '%s',
        'trialDays'             => '%d',
        'status'                => '%s',
        'customerName'          => '%s',
        'customerEmail'         => '%s',
        'manageUrl'             => '%s',
        'nextRenewalAt'         => '%s',
        'trialEndsAt'           => '%s',
        'canceledAt'            => '%s',
        'providerMeta'          => '%s',
    ];

    /** Columns a later gateway report may change. */
    private const UPDATE_FORMATS = [
        'status'        => '%s',
        'nextRenewalAt' => '%s',
        'trialEndsAt'   => '%s',
        'canceledAt'    => '%s',
    ];

    public function add(Subscription $subscription): int
    {
        $data = array_intersect_key($subscription->toArray(), self::INSERT_FORMATS);
        $now = current_time('mysql');
        $row = array_merge($data, ['dateCreated' => $now, 'dateUpdated' => $now]);

        $result = $this->wpdb->insert(
            $this->table,
            $row,
            array_merge(array_values(array_intersect_key(self::INSERT_FORMATS, $data)), ['%s', '%s'])
        );
        if ($result === false) {
            throw new QueryExecutionException(BackendStrings::getExceptionStrings()['unable_to_add_data'] . __CLASS__);
        }

        return (int) $this->wpdb->insert_id;
    }

    public function update(Subscription $subscription): void
    {
        $data = array_intersect_key($subscription->toArray(), self::UPDATE_FORMATS);
        $row = array_merge($data, ['dateUpdated' => current_time('mysql')]);

        $result = $this->wpdb->update(
            $this->table,
            $row,
            ['id' => $subscription->getId()],
            array_merge(array_values(array_intersect_key(self::UPDATE_FORMATS, $data)), ['%s']),
            ['%d']
        );
        if ($result === false) {
            throw new QueryExecutionException(BackendStrings::getExceptionStrings()['unable_to_add_data'] . __CLASS__);
        }
    }

    public function attachEntry(int $id, int $entryId): bool
    {
        $result = $this->wpdb->query($this->wpdb->prepare(
            "UPDATE {$this->table} SET entryId = %d, dateUpdated = %s WHERE id = %d AND entryId IS NULL",
            $entryId,
            current_time('mysql'),
            $id
        ));
        if ($result === false) {
            throw new QueryExecutionException(BackendStrings::getExceptionStrings()['unable_to_add_data'] . __CLASS__);
        }

        return $result > 0;
    }

    public function detachEntry(int $id, int $entryId): void
    {
        $result = $this->wpdb->query($this->wpdb->prepare(
            "UPDATE {$this->table} SET entryId = NULL, dateUpdated = %s WHERE id = %d AND entryId = %d",
            current_time('mysql'),
            $id,
            $entryId
        ));
        if ($result === false) {
            throw new QueryExecutionException(BackendStrings::getExceptionStrings()['unable_to_add_data'] . __CLASS__);
        }
    }

    public function getByGatewaySubscriptionId(string $gatewaySubscriptionId): ?Subscription
    {
        if ($gatewaySubscriptionId === '') {
            return null;
        }

        return $this->findOne('gatewaySubscriptionId = %s', $gatewaySubscriptionId);
    }

    public function getByEntryId(int $entryId): ?Subscription
    {
        if ($entryId <= 0) {
            return null;
        }

        return $this->findOne('entryId = %d', $entryId);
    }

    public function getByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $rows = $this->wpdb->get_results(
            $this->wpdb->prepare("SELECT * FROM {$this->table} WHERE id IN ({$placeholders})", ...$ids),
            ARRAY_A
        );

        $subscriptions = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $subscriptions[(int) $row['id']] = SubscriptionFactory::create($row);
        }

        return $subscriptions;
    }

    /**
     * @param int|string $value
     */
    private function findOne(string $condition, $value): ?Subscription
    {
        $row = $this->wpdb->get_row(
            $this->wpdb->prepare("SELECT * FROM {$this->table} WHERE {$condition} ORDER BY id DESC LIMIT 1", $value),
            ARRAY_A
        );

        return is_array($row) ? SubscriptionFactory::create($row) : null;
    }
}
