<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Repository\Payment;

/**
 * ORDER BY column for the Payments list (`p` is the payments table, `f` the forms table).
 */
class PaymentListOrder
{
    private const COLUMNS = [
        'id' => 'p.id',
        'transactionId' => 'p.transactionId',
        'formName' => 'f.name',
        'amount' => 'p.amount',
        'paymentMethod' => 'p.paymentMethod',
        'status' => 'p.status',
        'dateCreated' => 'p.dateCreated',
    ];

    /**
     * @param array<string, mixed>|null $params
     * @param array<int|string, mixed> $orderParams Receives the values for the column's placeholders.
     */
    public static function column(?array $params, array &$orderParams): string
    {
        $orderBy = (string) ($params['orderBy'] ?? 'dateCreated');
        if ($orderBy === 'customerName') {
            return PaymentCustomerSort::orderExpression($params['customerSortKeys'] ?? null, $orderParams);
        }

        return self::COLUMNS[$orderBy] ?? 'p.dateCreated';
    }
}
