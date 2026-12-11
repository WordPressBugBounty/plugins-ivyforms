<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Factory\Subscription;

use IvyForms\Entity\Subscription\Subscription as SubscriptionEntity;
use IvyForms\ValueObjects\Subscription\Subscription as SubscriptionValueObject;

class SubscriptionFactory
{
    /**
     * @param array<string, mixed> $data A database row or an array of the same shape
     */
    public static function create(array $data): SubscriptionEntity
    {
        $entryId = (int) ($data['entryId'] ?? 0);
        $status = (string) ($data['status'] ?? SubscriptionValueObject::STATUS_INCOMPLETE);

        return new SubscriptionEntity(new SubscriptionValueObject([
            'id'                    => (int) ($data['id'] ?? 0),
            'formId'                => (int) ($data['formId'] ?? 0),
            'entryId'               => $entryId > 0 ? $entryId : null,
            'gateway'               => (string) ($data['gateway'] ?? ''),
            'gatewaySubscriptionId' => (string) ($data['gatewaySubscriptionId'] ?? ''),
            'gatewayCustomerId'     => self::optional($data['gatewayCustomerId'] ?? null),
            'planName'              => (string) ($data['planName'] ?? ''),
            'billingInterval'       => (string) ($data['billingInterval'] ?? ''),
            'amount'                => (int) ($data['amount'] ?? 0),
            'currency'              => strtoupper((string) ($data['currency'] ?? 'USD')),
            'trialDays'             => max(0, (int) ($data['trialDays'] ?? 0)),
            'status'                => in_array($status, SubscriptionValueObject::STATUSES, true)
                ? $status
                : SubscriptionValueObject::STATUS_INCOMPLETE,
            'customerName'          => self::optional($data['customerName'] ?? null),
            'customerEmail'         => self::optional($data['customerEmail'] ?? null),
            'manageUrl'             => self::optional($data['manageUrl'] ?? null),
            'nextRenewalAt'         => self::optional($data['nextRenewalAt'] ?? null),
            'trialEndsAt'           => self::optional($data['trialEndsAt'] ?? null),
            'canceledAt'            => self::optional($data['canceledAt'] ?? null),
            'providerMeta'          => self::optional($data['providerMeta'] ?? null),
            'dateCreated'           => self::optional($data['dateCreated'] ?? null),
            'dateUpdated'           => self::optional($data['dateUpdated'] ?? null),
        ]));
    }

    /**
     * @param mixed $value
     */
    private static function optional($value): ?string
    {
        return $value !== null && $value !== '' ? (string) $value : null;
    }
}
