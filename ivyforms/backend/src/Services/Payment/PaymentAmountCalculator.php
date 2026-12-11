<?php

namespace IvyForms\Services\Payment;

use IvyForms\Common\Features\Features;

/**
 * Server-side payment total calculation from product/quantity fields.
 */
class PaymentAmountCalculator
{
    /**
     * Release flag for pairing each product with its mapped quantity, else the first unmapped one.
     */
    public const QUANTITY_PAIRING_FLAG = 'payment-quantity-pairing';

    private ProductSelectionSubtotalCalculator $productSubtotalCalculator;

    public function __construct(?ProductSelectionSubtotalCalculator $productSubtotalCalculator = null)
    {
        $this->productSubtotalCalculator = $productSubtotalCalculator ?? new ProductSelectionSubtotalCalculator();
    }

    /**
     * @param array<int, array<string, mixed>> $formFields
     * @param array<string, mixed> $submissionData
     */
    public function calculateTotal(array $formFields, array $submissionData, string $currency = 'USD'): float
    {
        $total = MoneyMinorUnits::fromMinor(
            $this->calculateTotalMinor($formFields, $submissionData, $currency),
            $currency
        );

        /**
         * Replace the server-calculated product×quantity cart sum.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - float $cartTotal
         * - array $formFields
         * - array $submissionData Values keyed by "{type}_{fieldIndex}"
         *
         * Example usage:
         * add_filter('ivyforms/payment/calculate_total', function ($cartTotal, $formFields, $submissionData) {
         *     return $cartTotal;
         * }, 10, 3);
         */
        $filtered = apply_filters('ivyforms/payment/calculate_total', $total, $formFields, $submissionData);
        if (!is_numeric($filtered)) {
            return $total;
        }

        $amount = (float) $filtered;
        if (!is_finite($amount) || $amount < 0) {
            return $total;
        }

        return round($amount, 2);
    }

    /**
     * Sum line totals in integer minor units so JPY / rounding cannot drift.
     *
     * @param array<int, array<string, mixed>> $formFields
     * @param array<string, mixed> $submissionData
     */
    public function calculateTotalMinor(
        array $formFields,
        array $submissionData,
        string $currency = 'USD'
    ): int {
        $lines = $this->buildPaymentCartLines($formFields, $submissionData, $currency);
        $total = 0;

        foreach ($lines as $line) {
            $total += (int) $line['lineTotalMinor'];
        }

        return $total;
    }

    /**
     * @param array<int, array<string, mixed>> $formFields
     * @param array<string, mixed> $submissionData
     * @return array<int, array<string, mixed>>
     */
    public function buildPaymentCartLines(
        array $formFields,
        array $submissionData,
        string $currency = 'USD'
    ): array {
        $products = [];
        $quantities = [];

        foreach ($formFields as $field) {
            $type = (string) ($field['type'] ?? '');
            if ($type === 'product') {
                $products[] = $field;
            } elseif ($type === 'quantity') {
                $quantities[] = $field;
            }
        }

        usort(
            $products,
            static fn(array $left, array $right): int =>
                ((int) ($left['fieldIndex'] ?? 0)) <=> ((int) ($right['fieldIndex'] ?? 0))
        );
        usort(
            $quantities,
            static fn(array $left, array $right): int =>
                ((int) ($left['fieldIndex'] ?? 0)) <=> ((int) ($right['fieldIndex'] ?? 0))
        );

        $usedQuantityIndexes = [];
        $lines = [];

        foreach ($products as $position => $productField) {
            $productIndex = (int) ($productField['fieldIndex'] ?? 0);
            $productKey = 'product_' . $productIndex;
            $rawProduct = $submissionData[$productKey] ?? null;

            $quantityField = Features::enabled(self::QUANTITY_PAIRING_FLAG)
                ? $this->findQuantityForProduct($productIndex, $quantities, $usedQuantityIndexes)
                : $this->findLinkedQuantityField($productIndex, $quantities, $usedQuantityIndexes, $position);

            if ($quantityField !== null) {
                $usedQuantityIndexes[] = (int) ($quantityField['fieldIndex'] ?? 0);
            }

            $unitSubtotal = $this->productSubtotalCalculator->compute($productField, $rawProduct);
            $quantity = $quantityField !== null
                ? MoneyParser::parseQuantity(
                    $submissionData['quantity_' . (int) ($quantityField['fieldIndex'] ?? 0)] ?? null
                )
                : 1;

            $safeQty = $quantity > 0 ? $quantity : 0;
            $lineTotalMinor = MoneyMinorUnits::toMinor($unitSubtotal, $currency) * $safeQty;
            $lines[] = [
                'productFieldIndex' => $productIndex,
                'lineTotalMinor' => $lineTotalMinor,
                'lineTotal' => MoneyMinorUnits::fromMinor($lineTotalMinor, $currency),
            ];
        }

        return $lines;
    }

    /**
     * @param array<int, array<string, mixed>> $quantities
     * @param array<int, int> $usedQuantityIndexes
     * @return array<string, mixed>|null
     */
    private function findLinkedQuantityField(
        int $productIndex,
        array $quantities,
        array $usedQuantityIndexes,
        int $position
    ): ?array {
        foreach ($quantities as $quantityField) {
            $qIndex = (int) ($quantityField['fieldIndex'] ?? 0);
            if (in_array($qIndex, $usedQuantityIndexes, true)) {
                continue;
            }

            $config = $this->parseQuantityConfig($quantityField);
            if (($config['linkedProductFieldIndex'] ?? null) === $productIndex) {
                return $quantityField;
            }
        }

        $unused = array_values(
            array_filter(
                $quantities,
                static fn(array $qtyField): bool =>
                    !in_array((int) ($qtyField['fieldIndex'] ?? 0), $usedQuantityIndexes, true)
            )
        );

        return $unused[$position] ?? null;
    }

    /**
     * The quantity mapped to this product, else the first remaining quantity mapped to no product.
     * A quantity mapped to another product is never used. The public Total and Pro's Total
     * resolver (TotalCartTotalResolver::matchQuantity) pair the same way.
     *
     * @param array<int, array<string, mixed>> $quantities
     * @param array<int, int> $usedQuantityIndexes
     * @return array<string, mixed>|null
     */
    private function findQuantityForProduct(
        int $productIndex,
        array $quantities,
        array $usedQuantityIndexes
    ): ?array {
        $unlinked = [];

        foreach ($quantities as $quantityField) {
            if (in_array((int) ($quantityField['fieldIndex'] ?? 0), $usedQuantityIndexes, true)) {
                continue;
            }

            $linkedIndex = $this->linkedProductIndex($quantityField);
            if ($linkedIndex === $productIndex) {
                return $quantityField;
            }

            if ($linkedIndex === null) {
                $unlinked[] = $quantityField;
            }
        }

        return $unlinked[0] ?? null;
    }

    /**
     * Read like parseQuantityFieldConfig() in the browser: a missing or negative index is unmapped.
     *
     * @param array<string, mixed> $quantityField
     */
    private function linkedProductIndex(array $quantityField): ?int
    {
        $linked = $this->parseQuantityConfig($quantityField)['linkedProductFieldIndex'] ?? null;
        if (!is_numeric($linked) || (float) $linked < 0) {
            return null;
        }

        return (int) round((float) $linked);
    }

    /**
     * @param array<string, mixed> $field
     * @return array<string, mixed>
     */
    private function parseQuantityConfig(array $field): array
    {
        $raw = (string) ($field['htmlContent'] ?? '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
