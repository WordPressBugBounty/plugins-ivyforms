<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Repository\Subscription;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Entity\Subscription\Subscription;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

interface SubscriptionRepositoryInterface
{
    /**
     * @return int The new row id
     * @throws QueryExecutionException
     */
    public function add(Subscription $subscription): int;

    /**
     * Write the fields a gateway may change later: status and dates. The entry link has its own
     * writes ({@see attachEntry()}, {@see detachEntry()}), so neither side overwrites the other.
     *
     * @throws QueryExecutionException
     */
    public function update(Subscription $subscription): void;

    /**
     * Link an entry to a subscription stored without one.
     *
     * @return bool False when the subscription already has an entry
     * @throws QueryExecutionException
     */
    public function attachEntry(int $id, int $entryId): bool;

    /**
     * Remove the subscription's link to this entry; a link to another entry stays.
     *
     * @throws QueryExecutionException
     */
    public function detachEntry(int $id, int $entryId): void;

    public function getById(int $id): ?object;

    public function getByGatewaySubscriptionId(string $gatewaySubscriptionId): ?Subscription;

    public function getByEntryId(int $entryId): ?Subscription;

    /**
     * @param list<int> $ids
     * @return array<int, Subscription> By id
     */
    public function getByIds(array $ids): array;
}
