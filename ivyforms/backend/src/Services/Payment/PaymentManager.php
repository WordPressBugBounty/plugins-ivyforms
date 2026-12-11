<?php

namespace IvyForms\Services\Payment;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Features\Features;
use IvyForms\Entity\Payment\Payment;
use IvyForms\Repository\Payment\PaymentRepositoryInterface;
use IvyForms\Services\Payment\Subscription\SubscriptionListDetails;

class PaymentManager
{
    private PaymentRepositoryInterface $paymentRepository;

    private PaymentListCustomerName $paymentListCustomerName;

    private SubscriptionListDetails $subscriptionListDetails;

    public function __construct(
        PaymentRepositoryInterface $paymentRepository,
        PaymentListCustomerName $paymentListCustomerName,
        SubscriptionListDetails $subscriptionListDetails
    ) {
        $this->paymentRepository = $paymentRepository;
        $this->paymentListCustomerName = $paymentListCustomerName;
        $this->subscriptionListDetails = $subscriptionListDetails;
    }

    public function createPayment(Payment $payment): int
    {
        return $this->paymentRepository->add($payment);
    }

    public function getPaymentByEntryId(int $entryId): ?Payment
    {
        return $this->paymentRepository->getByEntryId($entryId);
    }

    /**
     * The entry's payment, with its subscription and every charge of it when it started one
     * (IVY-1797). Null when the entry has no payment.
     *
     * @return array<string, mixed>|null
     */
    public function getEntryPaymentDetails(int $entryId): ?array
    {
        $payment = $this->getPaymentByEntryId($entryId);
        if ($payment === null) {
            return null;
        }

        $details = $payment->toArray();
        $subscription = $this->subscriptionListDetails->forEntry($entryId);
        if ($subscription !== null) {
            $details['subscription'] = $subscription;
            $details['payments'] = array_map(
                static fn(Payment $charge): array => $charge->toArray(),
                $this->paymentRepository->getAllByEntryId($entryId)
            );
        }

        return $details;
    }

    public function paymentExistsByTransactionId(string $transactionId): bool
    {
        return $this->paymentRepository->existsByTransactionId($transactionId);
    }

    public function paymentAlreadyLinkedToEntry(string $transactionId): bool
    {
        $existing = $this->getByTransactionId($transactionId);

        return $existing !== null && (int) $existing->getEntryId() > 0;
    }

    public function getByTransactionId(string $transactionId): ?Payment
    {
        return $this->paymentRepository->getByTransactionId($transactionId);
    }

    public function getPaymentByTransactionId(string $transactionId): ?Payment
    {
        return $this->getByTransactionId($transactionId);
    }

    public function getPaymentByProviderOrderId(string $orderId): ?Payment
    {
        return $this->paymentRepository->findByProviderOrderId($orderId);
    }

    public function updatePaymentStatus(int $id, string $status): bool
    {
        return $this->paymentRepository->updateStatus($id, $status);
    }

    public function updatePayment(Payment $payment): void
    {
        $this->paymentRepository->update($payment);
    }

    /**
     * Insert or update a payment keyed by transactionId (Stripe PaymentIntent id).
     * Returns false when a succeeded payment is already linked to an entry.
     */
    public function upsertByTransactionId(Payment $payment): bool
    {
        $existing = $this->getByTransactionId($payment->getTransactionId());
        if ($existing === null) {
            return $this->insertOrReload($payment);
        }

        return $this->updateExistingPayment($existing, $payment);
    }

    private function insertOrReload(Payment $payment): bool
    {
        try {
            $this->createPayment($payment);

            return true;
        } catch (QueryExecutionException $e) {
            $existing = $this->getByTransactionId($payment->getTransactionId());
            if ($existing === null) {
                throw $e;
            }

            return $this->updateExistingPayment($existing, $payment);
        }
    }

    private function updateExistingPayment(Payment $existing, Payment $incoming): bool
    {
        if ($this->isDuplicateSucceeded($existing, $incoming)) {
            return false;
        }

        if ($existing->getStatus() === 'succeeded' && $incoming->getStatus() !== 'succeeded') {
            return true;
        }

        $this->mergePaymentUpdate($existing, $incoming);
        $this->updatePayment($existing);

        return true;
    }

    private function isDuplicateSucceeded(Payment $existing, Payment $incoming): bool
    {
        return $existing->getStatus() === 'succeeded'
            && $existing->getEntryId()
            && $incoming->getStatus() === 'succeeded'
            && $incoming->getEntryId();
    }

    private function mergePaymentUpdate(Payment $existing, Payment $incoming): void
    {
        $existing->setStatus($incoming->getStatus());
        if ($incoming->getEntryId()) {
            $existing->setEntryId($incoming->getEntryId());
        }
        if ($incoming->getSquareReceiptUrl()) {
            $existing->setSquareReceiptUrl($incoming->getSquareReceiptUrl());
        }
        if ($incoming->getProviderMeta()) {
            $existing->setProviderMeta($incoming->getProviderMeta());
        }
        if ($incoming->getCustomerName()) {
            $existing->setCustomerName($incoming->getCustomerName());
        }
        // A pending first charge learns which subscription it started once the entry is saved.
        if ($incoming->getSubscriptionId()) {
            $existing->setSubscription($incoming->getType(), $incoming->getSubscriptionId());
        }
    }

    /**
     * @param array<string, mixed> $criteria
     * @return array{items: array<int, array<string, mixed>>, total: int, meta: array<string, mixed>}
     */
    public function searchPayments(array $criteria): array
    {
        // payments-customer-sort (IVY-1750): sort by the customer the list shows.
        if (($criteria['orderBy'] ?? '') === 'customerName' && Features::enabled('payments-customer-sort')) {
            $criteria['customerSortKeys'] = $this->customerSortKeys();
        }

        $result = $this->paymentRepository->search($criteria);
        $items = $this->paymentListCustomerName->attach($result['data'] ?? []);
        $items = $this->subscriptionListDetails->attach($items);

        return [
            'items' => $items,
            'total' => (int) ($result['meta']['total'] ?? 0),
            'meta' => $result['meta'],
        ];
    }

    /**
     * Mapped Name and Email entry field keys for each form and gateway that has payments.
     *
     * @return array<int, array{formId: int, paymentMethod: string, name: string, email: string}>
     */
    private function customerSortKeys(): array
    {
        $sortKeys = [];
        foreach ($this->paymentRepository->findFormGatewaySettings() as $row) {
            $paymentMethod = (string) ($row['paymentMethod'] ?? '');
            $mapped = $this->paymentListCustomerName->mappedFieldKeys(
                $row['integrationSettings'] ?? null,
                $paymentMethod
            );
            if ($mapped['name'] !== '' || $mapped['email'] !== '') {
                $sortKeys[] = ['formId' => (int) ($row['formId'] ?? 0), 'paymentMethod' => $paymentMethod] + $mapped;
            }
        }

        return $sortKeys;
    }
}
