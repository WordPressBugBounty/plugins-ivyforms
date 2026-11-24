<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Repository\Payment;

use IvyForms\Common\Features\Features;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Field\FieldsTable;

/**
 * WHERE clause for the Payments list search box (`p` is the payments table, `f` the forms table).
 *
 * The customer is matched where the list reads it from: the name stored on the payment, else the
 * linked entry's top-level Name and Email fields.
 */
class PaymentSearchClause
{
    /** @var \wpdb */
    private $wpdb;

    /**
     * @param \wpdb $wpdb
     */
    public function __construct($wpdb)
    {
        $this->wpdb = $wpdb;
    }

    /**
     * @param array<int|string, mixed> $queryParams Receives the values for the clause's placeholders.
     */
    public function build(string $search, array &$queryParams): string
    {
        $like = '%' . $this->wpdb->esc_like($search) . '%';

        // Without payments-search-status (IVY-1749) the search works as before.
        if (!Features::enabled('payments-search-status')) {
            array_push($queryParams, $like, $like, $like, $like);

            return '(p.transactionId LIKE %s OR f.name LIKE %s OR (p.customerName LIKE %s OR ('
                . "(p.customerName IS NULL OR TRIM(p.customerName) = '') AND "
                . $this->entryCustomerSql() . ')))';
        }

        array_push($queryParams, $like, $like, $like, $like, $like);
        $clause = '(p.transactionId LIKE %s OR p.paymentMethod LIKE %s OR f.name LIKE %s OR p.customerName LIKE %s OR '
            . $this->entryCustomerSql();

        if (ctype_digit($search)) {
            $clause .= ' OR p.id = %d';
            $queryParams[] = (int) $search;
        }

        return $clause . ')';
    }

    /**
     * The linked entry has a Name or Email field matching the search. One %s placeholder.
     */
    private function entryCustomerSql(): string
    {
        $entryFieldsTable = EntryFieldsTable::getTableName();
        $fieldsTable = FieldsTable::getTableName();

        return "(p.entryId > 0 AND EXISTS (
                SELECT 1
                FROM {$entryFieldsTable} ef
                INNER JOIN {$fieldsTable} fld ON fld.id = ef.fieldId
                WHERE ef.entryId = p.entryId
                  AND (fld.parentId IS NULL OR fld.parentId = 0)
                  AND fld.type IN ('name', 'email')
                  AND ef.fieldValue LIKE %s
            ))";
    }
}
