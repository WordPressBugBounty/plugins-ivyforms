<?php

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Services\InstallActions\DB\Form\FormsTable;
use IvyForms\Services\InstallActions\DB\GoogleSheets\GoogleSheetsTable;

/**
 * Removes Google Sheets integrations whose form no longer exists.
 *
 * Earlier uninstalls dropped the forms table but kept the integrations table, so after a reinstall
 * a new form could reuse an old form ID and send its submissions to the old spreadsheet.
 */
class DeleteOrphanedGoogleSheetsIntegrations
{
    /**
     * @return bool
     * @throws InvalidArgumentException
     */
    public static function run(): bool
    {
        global $wpdb;

        $integrationsTable = GoogleSheetsTable::getTableName();
        $formsTable        = FormsTable::getTableName();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $result = $wpdb->query(
            "DELETE integrations FROM `{$integrationsTable}` AS integrations "
            . "LEFT JOIN `{$formsTable}` AS forms ON forms.id = integrations.form_id "
            . 'WHERE forms.id IS NULL'
        );

        return $result !== false;
    }
}
