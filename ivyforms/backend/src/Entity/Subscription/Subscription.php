<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Entity\Subscription;

use IvyForms\ValueObjects\Subscription\Subscription as SubscriptionValueObject;

class Subscription
{
    private SubscriptionValueObject $subscription;

    public function __construct(SubscriptionValueObject $subscription)
    {
        $this->subscription = $subscription;
    }

    public function getId(): int
    {
        return $this->subscription->id;
    }

    public function setId(int $id): void
    {
        $this->subscription->id = $id;
    }

    public function getFormId(): int
    {
        return $this->subscription->formId;
    }

    public function getEntryId(): ?int
    {
        return $this->subscription->entryId;
    }

    public function setEntryId(?int $entryId): void
    {
        $this->subscription->entryId = $entryId !== null && $entryId > 0 ? $entryId : null;
    }

    public function getGateway(): string
    {
        return $this->subscription->gateway;
    }

    public function getGatewaySubscriptionId(): string
    {
        return $this->subscription->gatewaySubscriptionId;
    }

    public function getGatewayCustomerId(): ?string
    {
        return $this->subscription->gatewayCustomerId;
    }

    public function getPlanName(): string
    {
        return $this->subscription->planName;
    }

    public function getBillingInterval(): string
    {
        return $this->subscription->billingInterval;
    }

    public function getAmount(): int
    {
        return $this->subscription->amount;
    }

    public function getCurrency(): string
    {
        return $this->subscription->currency;
    }

    public function getTrialDays(): int
    {
        return $this->subscription->trialDays;
    }

    public function getStatus(): string
    {
        return $this->subscription->status;
    }

    public function setStatus(string $status): void
    {
        $this->subscription->status = $status;
    }

    public function getCustomerName(): ?string
    {
        return $this->subscription->customerName;
    }

    public function getCustomerEmail(): ?string
    {
        return $this->subscription->customerEmail;
    }

    public function getManageUrl(): ?string
    {
        return $this->subscription->manageUrl;
    }

    public function getNextRenewalAt(): ?string
    {
        return $this->subscription->nextRenewalAt;
    }

    public function setNextRenewalAt(?string $nextRenewalAt): void
    {
        $this->subscription->nextRenewalAt = $nextRenewalAt;
    }

    public function getTrialEndsAt(): ?string
    {
        return $this->subscription->trialEndsAt;
    }

    public function setTrialEndsAt(?string $trialEndsAt): void
    {
        $this->subscription->trialEndsAt = $trialEndsAt;
    }

    public function getCanceledAt(): ?string
    {
        return $this->subscription->canceledAt;
    }

    public function setCanceledAt(?string $canceledAt): void
    {
        $this->subscription->canceledAt = $canceledAt;
    }

    public function getProviderMeta(): ?string
    {
        return $this->subscription->providerMeta;
    }

    public function getDateCreated(): ?string
    {
        return $this->subscription->dateCreated;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->subscription->toArray();
    }
}
