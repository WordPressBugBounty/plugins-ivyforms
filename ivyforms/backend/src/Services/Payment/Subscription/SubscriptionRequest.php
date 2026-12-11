<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Payment\Subscription;

/**
 * What a gateway needs to start a subscription for a submission: the form's plan, the amount
 * charged each period (the form's payment total) and the customer's address.
 */
final class SubscriptionRequest
{
    private string $planName;

    private string $interval;

    private int $trialDays;

    private int $amountMinor;

    private string $currency;

    private string $customerEmail;

    public function __construct(
        string $planName,
        string $interval,
        int $trialDays,
        int $amountMinor,
        string $currency,
        string $customerEmail
    ) {
        $this->planName = $planName;
        $this->interval = $interval;
        $this->trialDays = $trialDays;
        $this->amountMinor = $amountMinor;
        $this->currency = strtoupper($currency);
        $this->customerEmail = $customerEmail;
    }

    public function getPlanName(): string
    {
        return $this->planName;
    }

    /**
     * One of SubscriptionSettings::INTERVALS.
     */
    public function getInterval(): string
    {
        return $this->interval;
    }

    public function getTrialDays(): int
    {
        return $this->trialDays;
    }

    public function getAmountMinor(): int
    {
        return $this->amountMinor;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * The address from the form's customer email field; empty when none is mapped or filled in.
     */
    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'planName'      => $this->planName,
            'interval'      => $this->interval,
            'trialDays'     => $this->trialDays,
            'amountMinor'   => $this->amountMinor,
            'currency'      => $this->currency,
            'customerEmail' => $this->customerEmail,
        ];
    }
}
