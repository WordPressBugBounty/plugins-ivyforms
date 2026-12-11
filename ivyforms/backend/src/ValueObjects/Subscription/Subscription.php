<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\ValueObjects\Subscription;

/**
 * A recurring payment started through a form, as the gateway last reported it.
 *
 * @SuppressWarnings(PHPMD.TooManyFields)
 */
final class Subscription
{
    public const STATUS_INCOMPLETE = 'incomplete';
    public const STATUS_TRIALING   = 'trialing';
    public const STATUS_ACTIVE     = 'active';
    public const STATUS_PAST_DUE   = 'past_due';
    public const STATUS_CANCELED   = 'canceled';

    public const STATUSES = [
        self::STATUS_INCOMPLETE,
        self::STATUS_TRIALING,
        self::STATUS_ACTIVE,
        self::STATUS_PAST_DUE,
        self::STATUS_CANCELED,
    ];

    public int $id;
    public int $formId;
    public ?int $entryId;
    public string $gateway;
    public string $gatewaySubscriptionId;
    public ?string $gatewayCustomerId;
    public string $planName;
    public string $billingInterval;
    /** Minor units charged each period. */
    public int $amount;
    public string $currency;
    public int $trialDays;
    public string $status;
    public ?string $customerName;
    public ?string $customerEmail;
    public ?string $manageUrl;
    public ?string $nextRenewalAt;
    public ?string $trialEndsAt;
    public ?string $canceledAt;
    public ?string $providerMeta;
    public ?string $dateCreated;
    public ?string $dateUpdated;

    /**
     * @param array<string, mixed> $data Normalized by {@see \IvyForms\Factory\Subscription\SubscriptionFactory}
     */
    public function __construct(array $data)
    {
        $this->id                    = (int) $data['id'];
        $this->formId                = (int) $data['formId'];
        $this->entryId               = $data['entryId'];
        $this->gateway               = (string) $data['gateway'];
        $this->gatewaySubscriptionId = (string) $data['gatewaySubscriptionId'];
        $this->gatewayCustomerId     = $data['gatewayCustomerId'];
        $this->planName              = (string) $data['planName'];
        $this->billingInterval       = (string) $data['billingInterval'];
        $this->amount                = (int) $data['amount'];
        $this->currency              = (string) $data['currency'];
        $this->trialDays             = (int) $data['trialDays'];
        $this->status                = (string) $data['status'];
        $this->customerName          = $data['customerName'];
        $this->customerEmail         = $data['customerEmail'];
        $this->manageUrl             = $data['manageUrl'];
        $this->nextRenewalAt         = $data['nextRenewalAt'];
        $this->trialEndsAt           = $data['trialEndsAt'];
        $this->canceledAt            = $data['canceledAt'];
        $this->providerMeta          = $data['providerMeta'];
        $this->dateCreated           = $data['dateCreated'];
        $this->dateUpdated           = $data['dateUpdated'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'                    => $this->id,
            'formId'                => $this->formId,
            'entryId'               => $this->entryId,
            'gateway'               => $this->gateway,
            'gatewaySubscriptionId' => $this->gatewaySubscriptionId,
            'gatewayCustomerId'     => $this->gatewayCustomerId,
            'planName'              => $this->planName,
            'billingInterval'       => $this->billingInterval,
            'amount'                => $this->amount,
            'currency'              => $this->currency,
            'trialDays'             => $this->trialDays,
            'status'                => $this->status,
            'customerName'          => $this->customerName,
            'customerEmail'         => $this->customerEmail,
            'manageUrl'             => $this->manageUrl,
            'nextRenewalAt'         => $this->nextRenewalAt,
            'trialEndsAt'           => $this->trialEndsAt,
            'canceledAt'            => $this->canceledAt,
            'providerMeta'          => $this->providerMeta,
            'dateCreated'           => $this->dateCreated,
            'dateUpdated'           => $this->dateUpdated,
        ];
    }
}
