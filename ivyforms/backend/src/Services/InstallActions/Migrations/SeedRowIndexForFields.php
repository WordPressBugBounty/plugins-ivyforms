<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\InstallActions\Migrations;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Services\InstallActions\DB\Field\FieldsTable;

/**
 * Seed: Initialize rowIndex for fields from AddRowColumnLayoutToFields migration
 *
 * This seed runs after AddRowColumnLayoutToFields migration to properly set rowIndex
 * for existing fields. It assigns each field its own row based on position.
 *
 * Activation runs again on every plugin update, so the seed records its completion
 * and runs only once per site. It also touches only forms whose fields all share
 * row 0 and column 0, which the grid layout never produces: a form arranged in one
 * row keeps its columns and widths.
 *
 * @package IvyForms\Services\InstallActions\Migrations
 */
class SeedRowIndexForFields
{
    private const COMPLETED_OPTION = 'ivyforms_row_index_seed_completed';

    /**
     * Run the seed
     *
     * @return bool True if successful, false otherwise
     * @throws InvalidArgumentException
     */
    public static function run(): bool
    {
        global $wpdb;

        if (get_option(self::COMPLETED_OPTION)) {
            return true;
        }

        $tableName = FieldsTable::getTableName();

        // Forms with more than one parent field, all still at row 0, column 0
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $forms = $wpdb->get_col(
            "SELECT formId FROM `{$tableName}`
            WHERE (`parentId` IS NULL OR `parentId` = 0)
            GROUP BY formId
            HAVING COUNT(*) > 1 AND SUM(`rowIndex` != 0 OR `columnIndex` != 0) = 0"
        );

        foreach ($forms as $formId) {
            // Get all parent fields for this form ordered by position
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $fields = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT id, position FROM `{$tableName}`
                    WHERE formId = %d
                    AND (`parentId` IS NULL OR `parentId` = 0)
                    ORDER BY position ASC",
                    $formId
                )
            );

            // Update each field with proper rowIndex (each field in its own row)
            foreach ($fields as $index => $field) {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $wpdb->update(
                    $tableName,
                    [
                        'rowIndex' => $index,
                        'columnIndex' => 0,
                        'width' => 100,
                    ],
                    ['id' => $field->id],
                    ['%d', '%d', '%d'],
                    ['%d']
                );
            }
        }

        if (!empty($forms) && defined('WP_DEBUG') && WP_DEBUG) {
            error_log('IvyForms Seed: Initialized rowIndex for ' . count($forms) . ' forms');
        }

        update_option(self::COMPLETED_OPTION, 1, false);

        return true;
    }

    /**
     * Rollback the seed (for development purposes)
     *
     * @return bool True if successful, false otherwise
     * @throws InvalidArgumentException
     */
    public static function rollback(): bool
    {
        global $wpdb;

        $tableName = FieldsTable::getTableName();

        // Reset all fields back to row 0
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $updateQuery = "UPDATE `{$tableName}` 
            SET `rowIndex` = 0,
                `columnIndex` = 0,
                `width` = 100
            WHERE (`parentId` IS NULL OR `parentId` = 0)";

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $result = $wpdb->query($updateQuery);

        delete_option(self::COMPLETED_OPTION);

        return $result !== false;
    }
}
