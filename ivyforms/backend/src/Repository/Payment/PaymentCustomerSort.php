<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Repository\Payment;

use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Field\FieldsTable;

/**
 * ORDER BY expression for the Payments list Customer column (`p` is the payments table).
 *
 * The list shows the name stored on the payment, else the linked entry's value of the Name field the
 * form maps for the gateway, else of the mapped Email field. The sort reads the same values in the
 * same order, so a payment shown without a customer sorts as NULL: first in ascending order, last in
 * descending order.
 */
class PaymentCustomerSort
{
    /**
     * @param mixed $sortKeys Mapped field keys per form and gateway
     *     (`formId`, `paymentMethod`, `name`, `email`), or null to sort on the old column.
     * @param array<int|string, mixed> $queryParams Receives the values for the placeholders the
     *     expression adds, in order.
     */
    public static function orderExpression($sortKeys, array &$queryParams): string
    {
        if (!is_array($sortKeys)) {
            return 'p.customerName';
        }

        $cases = [];
        foreach ($sortKeys as $key) {
            $method = (string) ($key['paymentMethod'] ?? '');
            if ($method === '') {
                continue;
            }

            $queryParams[] = (int) ($key['formId'] ?? 0);
            $queryParams[] = $method;
            $nameSql = self::fieldValueSql((string) ($key['name'] ?? ''), $queryParams);
            $emailSql = self::fieldValueSql((string) ($key['email'] ?? ''), $queryParams);

            $cases[] = "WHEN p.formId = %d AND p.paymentMethod = %s THEN COALESCE({$nameSql}, {$emailSql})";
        }

        $entryCustomer = $cases === [] ? 'NULL' : 'CASE ' . implode(' ', $cases) . ' END';

        return "COALESCE(NULLIF(TRIM(p.customerName), ''), {$entryCustomer})";
    }

    /**
     * The linked entry's non-empty value of a top-level Name or Email field (`name_3`), or NULL.
     *
     * @param array<int|string, mixed> $queryParams
     */
    private static function fieldValueSql(string $fieldKey, array &$queryParams): string
    {
        if (preg_match('/^(name|email)_\d+$/', $fieldKey) !== 1) {
            return 'NULL';
        }

        $entryFieldsTable = EntryFieldsTable::getTableName();
        $fieldsTable = FieldsTable::getTableName();
        $queryParams[] = $fieldKey;

        return "(SELECT NULLIF(ef.fieldValue, '')
                FROM {$entryFieldsTable} ef
                INNER JOIN {$fieldsTable} fld ON fld.id = ef.fieldId
                WHERE ef.entryId = p.entryId
                  AND (fld.parentId IS NULL OR fld.parentId = 0)
                  AND CONCAT(fld.type, '_', fld.fieldIndex) = %s
                LIMIT 1)";
    }
}
