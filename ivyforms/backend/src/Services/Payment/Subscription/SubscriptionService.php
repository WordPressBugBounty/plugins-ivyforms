<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Payment\Subscription;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Entity\Payment\Payment as PaymentEntity;
use IvyForms\Entity\Subscription\Subscription;
use IvyForms\Factory\Subscription\SubscriptionFactory;
use IvyForms\Repository\Subscription\SubscriptionRepositoryInterface;
use IvyForms\Services\InstallActions\Migrations\EnsureSubscriptionSchema;
use IvyForms\Services\Payment\PaymentManager;
use IvyForms\ValueObjects\Payment\Payment as PaymentValueObject;
use IvyForms\ValueObjects\Subscription\Subscription as SubscriptionValueObject;

/**
 * Stores subscriptions and their charges (IVY-1797). The submission records the signup; gateway
 * webhooks report the later charges and status changes through the public methods here.
 */
class SubscriptionService
{
    private SubscriptionRepositoryInterface $subscriptionRepository;

    private PaymentManager $paymentManager;

    public function __construct(
        SubscriptionRepositoryInterface $subscriptionRepository,
        PaymentManager $paymentManager
    ) {
        $this->subscriptionRepository = $subscriptionRepository;
        $this->paymentManager = $paymentManager;
    }

    /**
     * Store the subscription a submission started and return it. A subscription already stored
     * (the finishing request after customer action, or the same request repeated) gets the entry
     * instead of a second row.
     *
     * @param array<string, mixed> $subscription The outcome's `subscription`: the gateway's
     *        report ({@see \IvyForms\Services\Payment\PaymentChargeResult::withSubscription()})
     *        plus `request` ({@see SubscriptionRequest::toArray()})
     * @throws QueryExecutionException
     */
    public function recordSignup(
        int $entryId,
        int $formId,
        string $gateway,
        array $subscription,
        ?string $customerName
    ): ?Subscription {
        $gatewaySubscriptionId = (string) ($subscription['gatewaySubscriptionId'] ?? '');
        if ($gatewaySubscriptionId === '' || !EnsureSubscriptionSchema::ensureCurrent()) {
            return null;
        }

        $existing = $this->subscriptionRepository->getByGatewaySubscriptionId($gatewaySubscriptionId);
        if ($existing !== null) {
            return $this->attachEntry($existing, $entryId);
        }

        $request = is_array($subscription['request'] ?? null) ? $subscription['request'] : [];
        $created = SubscriptionFactory::create([
            'formId'                => $formId,
            'entryId'               => $entryId,
            'gateway'               => $gateway,
            'gatewaySubscriptionId' => $gatewaySubscriptionId,
            'gatewayCustomerId'     => $subscription['gatewayCustomerId'] ?? null,
            'planName'              => $request['planName'] ?? '',
            'billingInterval'       => $request['interval'] ?? '',
            'amount'                => $request['amountMinor'] ?? 0,
            'currency'              => $request['currency'] ?? 'USD',
            'trialDays'             => $request['trialDays'] ?? 0,
            'status'                => $subscription['status'] ?? SubscriptionValueObject::STATUS_INCOMPLETE,
            'customerName'          => $customerName,
            'customerEmail'         => $request['customerEmail'] ?? null,
            'manageUrl'             => $subscription['manageUrl'] ?? null,
            'nextRenewalAt'         => self::siteTime($subscription['nextRenewalAt'] ?? null),
            'trialEndsAt'           => self::siteTime($subscription['trialEndsAt'] ?? null),
            'providerMeta'          => $subscription['providerMeta'] ?? null,
        ]);
        try {
            $created->setId($this->subscriptionRepository->add($created));
        } catch (QueryExecutionException $exception) {
            // Two requests for the same subscription can both miss the row; the unique key keeps
            // the first one's, so the second uses it instead of failing after the charge.
            $stored = $this->subscriptionRepository->getByGatewaySubscriptionId($gatewaySubscriptionId);
            if ($stored === null) {
                throw $exception;
            }

            return $this->attachEntry($stored, $entryId);
        }

        /**
         * A form submission started a subscription.
         *
         * @since 1.7.0
         *
         * Arguments:
         * - Subscription $subscription
         */
        do_action('ivyforms/subscription/created', $created);

        return $created;
    }

    /**
     * Unlink the subscription from an entry the submission deletes because its payment could not be
     * stored, so a later signup for the same subscription can link its own entry.
     *
     * @throws QueryExecutionException
     */
    public function detachEntry(int $subscriptionId, int $entryId): void
    {
        if ($subscriptionId > 0 && $entryId > 0 && EnsureSubscriptionSchema::isCurrent()) {
            $this->subscriptionRepository->detachEntry($subscriptionId, $entryId);
        }
    }

    /**
     * Link the entry to a subscription stored without one. Only the link is written, so a status
     * the gateway reported after this row was read is not overwritten.
     *
     * @throws QueryExecutionException
     */
    private function attachEntry(Subscription $subscription, int $entryId): Subscription
    {
        if ($entryId <= 0 || $subscription->getEntryId() !== null) {
            return $subscription;
        }

        if ($this->subscriptionRepository->attachEntry($subscription->getId(), $entryId)) {
            $subscription->setEntryId($entryId);

            return $subscription;
        }

        // Another request linked its entry first.
        return $this->subscriptionRepository->getByGatewaySubscriptionId($subscription->getGatewaySubscriptionId())
            ?? $subscription;
    }

    /**
     * Store a charge the gateway reports for a subscription: its first charge, or a renewal.
     * The same transaction reported twice updates the one row.
     *
     * @param string $type {@see PaymentValueObject::TYPE_SUBSCRIPTION} or {@see PaymentValueObject::TYPE_RENEWAL}
     * @return bool False when the gateway's subscription is not one of ours
     * @throws QueryExecutionException
     */
    public function recordGatewayPayment(
        string $gatewaySubscriptionId,
        string $type,
        string $transactionId,
        int $amountMinor,
        string $currency,
        ?string $receiptUrl,
        string $status = 'succeeded'
    ): bool {
        $subscription = $this->findSubscription($gatewaySubscriptionId);
        if ($subscription === null || $transactionId === '') {
            return false;
        }

        $payment = new PaymentEntity(new PaymentValueObject(
            0,
            $subscription->getEntryId(),
            $subscription->getFormId(),
            $transactionId,
            $subscription->getGateway(),
            $subscription->getCustomerName(),
            $amountMinor,
            strtoupper($currency),
            $receiptUrl
        ));
        $payment->setStatus($status);
        $payment->setSubscription($type, $subscription->getId());
        $this->paymentManager->upsertByTransactionId($payment);

        /**
         * A gateway reported a charge of a subscription.
         *
         * @since 1.7.0
         *
         * Arguments:
         * - PaymentEntity $payment
         * - Subscription $subscription
         */
        do_action('ivyforms/subscription/payment_recorded', $payment, $subscription);

        return true;
    }

    /**
     * Store what the gateway now reports about a subscription. Dates are Unix timestamps; a null
     * date keeps the stored one, except that a subscription that is not canceled has no cancel date.
     *
     * @return bool False when the gateway's subscription is not one of ours
     * @throws QueryExecutionException
     */
    public function updateFromGateway(
        string $gatewaySubscriptionId,
        string $status,
        ?int $nextRenewalAt = null,
        ?int $trialEndsAt = null,
        ?int $canceledAt = null
    ): bool {
        $subscription = $this->findSubscription($gatewaySubscriptionId);
        if ($subscription === null || !in_array($status, SubscriptionValueObject::STATUSES, true)) {
            return false;
        }

        $previousStatus = $subscription->getStatus();
        $subscription->setStatus($status);
        if ($nextRenewalAt !== null) {
            $subscription->setNextRenewalAt(self::siteTime($nextRenewalAt));
        }
        if ($trialEndsAt !== null) {
            $subscription->setTrialEndsAt(self::siteTime($trialEndsAt));
        }
        $this->applyCancellation($subscription, $status, $canceledAt);
        $this->subscriptionRepository->update($subscription);

        if ($previousStatus !== $status) {
            /**
             * A subscription's status changed (for example active to past due, or canceled).
             *
             * @since 1.7.0
             *
             * Arguments:
             * - Subscription $subscription
             * - string $previousStatus
             */
            do_action('ivyforms/subscription/status_changed', $subscription, $previousStatus);
        }

        return true;
    }

    /**
     * A canceled subscription keeps the first cancel date when a later report has none (a replayed
     * event); one that is not canceled has none.
     */
    private function applyCancellation(Subscription $subscription, string $status, ?int $canceledAt): void
    {
        if ($status !== SubscriptionValueObject::STATUS_CANCELED) {
            $subscription->setCanceledAt(null);

            return;
        }

        $subscription->setNextRenewalAt(null);
        if ($canceledAt !== null || $subscription->getCanceledAt() === null) {
            $subscription->setCanceledAt(self::siteTime($canceledAt ?? time()));
        }
    }

    public function getForEntry(int $entryId): ?Subscription
    {
        return EnsureSubscriptionSchema::isCurrent() ? $this->subscriptionRepository->getByEntryId($entryId) : null;
    }

    public function getByGatewaySubscriptionId(string $gatewaySubscriptionId): ?Subscription
    {
        return $this->findSubscription($gatewaySubscriptionId);
    }

    /**
     * @param list<int> $ids
     * @return array<int, Subscription> By id
     */
    public function getByIds(array $ids): array
    {
        return EnsureSubscriptionSchema::isCurrent() ? $this->subscriptionRepository->getByIds($ids) : [];
    }

    private function findSubscription(string $gatewaySubscriptionId): ?Subscription
    {
        if ($gatewaySubscriptionId === '' || !EnsureSubscriptionSchema::isCurrent()) {
            return null;
        }

        return $this->subscriptionRepository->getByGatewaySubscriptionId($gatewaySubscriptionId);
    }

    /**
     * A Unix timestamp as a MySQL DATETIME in site time, the clock the plugin's dates use.
     *
     * @param mixed $timestamp
     */
    private static function siteTime($timestamp): ?string
    {
        if (!is_numeric($timestamp) || (int) $timestamp <= 0) {
            return null;
        }

        return get_date_from_gmt(gmdate('Y-m-d H:i:s', (int) $timestamp));
    }
}
