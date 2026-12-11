<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Payment\Subscription;

use IvyForms\Entity\Subscription\Subscription;
use IvyForms\Repository\Subscription\SubscriptionRepositoryInterface;
use IvyForms\Services\InstallActions\Migrations\EnsureSubscriptionSchema;
use IvyForms\ValueObjects\Form\SubscriptionSettings;

/**
 * The subscription details the admin shows next to payments and on an entry (IVY-1797).
 */
class SubscriptionListDetails
{
    private SubscriptionRepositoryInterface $subscriptionRepository;

    public function __construct(SubscriptionRepositoryInterface $subscriptionRepository)
    {
        $this->subscriptionRepository = $subscriptionRepository;
    }

    public static function isAvailable(): bool
    {
        return SubscriptionSettings::isFeatureEnabled() && EnsureSubscriptionSchema::isCurrent();
    }

    /**
     * The payment rows with a `subscription` key on each subscription or renewal charge.
     *
     * @param list<array<string, mixed>> $rows Payment rows with `subscriptionId`
     * @return list<array<string, mixed>>
     */
    public function attach(array $rows): array
    {
        if (!self::isAvailable()) {
            return $rows;
        }

        $subscriptions = $this->subscriptionRepository->getByIds(array_map(
            static fn(array $row): int => (int) ($row['subscriptionId'] ?? 0),
            $rows
        ));

        foreach ($rows as &$row) {
            $subscription = $subscriptions[(int) ($row['subscriptionId'] ?? 0)] ?? null;
            if ($subscription !== null) {
                $row['subscription'] = self::present($subscription);
            }
        }

        return $rows;
    }

    /**
     * @return array<string, int|string|null>|null
     */
    public function forEntry(int $entryId): ?array
    {
        if (!self::isAvailable() || $entryId <= 0) {
            return null;
        }

        $subscription = $this->subscriptionRepository->getByEntryId($entryId);

        return $subscription !== null ? self::present($subscription) : null;
    }

    /**
     * @return array<string, int|string|null>
     */
    public static function present(Subscription $subscription): array
    {
        return [
            'id'              => $subscription->getId(),
            'gateway'         => $subscription->getGateway(),
            'planName'        => $subscription->getPlanName(),
            'billingInterval' => $subscription->getBillingInterval(),
            'amount'          => $subscription->getAmount(),
            'currency'        => $subscription->getCurrency(),
            'trialDays'       => $subscription->getTrialDays(),
            'status'          => $subscription->getStatus(),
            'manageUrl'       => $subscription->getManageUrl(),
            'nextRenewalAt'   => $subscription->getNextRenewalAt(),
            'trialEndsAt'     => $subscription->getTrialEndsAt(),
            'canceledAt'      => $subscription->getCanceledAt(),
            'dateCreated'     => $subscription->getDateCreated(),
        ];
    }
}
