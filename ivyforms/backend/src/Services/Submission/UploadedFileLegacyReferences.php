<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Services\Entry\UploadedFilePath;
use IvyForms\Services\Entry\UploadedFileStoredValue;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Field\FieldsTable;
use Throwable;

/**
 * Names of the files in the public entry directory that File Upload values of saved
 * entries point to. The directory also holds other files (images that Pro's Signature
 * and Rich Text fields embed by their public URL), which must stay where they are.
 */
final class UploadedFileLegacyReferences
{
    /**
     * Entry field rows after $afterId, oldest first, up to $limit: each row's id and the
     * names of the entry uploads its value points to (none for a value without one).
     * Null when the entries could not be read.
     *
     * @return list<array{id: int, names: list<string>}>|null
     */
    public static function rowsAfter(int $afterId, int $limit): ?array
    {
        try {
            $rows = self::valuesAfter($afterId, max(1, $limit));
            if ($rows === null) {
                return null;
            }

            $references = [];
            foreach ($rows as $row) {
                $references[] = [
                    'id'    => (int) $row['id'],
                    // A name of digits only is an integer array key.
                    'names' => array_map('strval', array_keys(self::namesIn($row['fieldValue']))),
                ];
            }

            return $references;
        } catch (Throwable $exception) {
            return null;
        }
    }

    /**
     * Values of File Upload fields, and of fields that no longer exist: those count
     * only when the value is a file URL or a list of them (UploadedFileStoredValue),
     * which HTML with an embedded image is not.
     *
     * @return array<int, array{id: string, fieldValue: string}>|null
     */
    private static function valuesAfter(int $lastId, int $limit): ?array
    {
        global $wpdb;

        $entryFields = EntryFieldsTable::getTableName();
        $fields = FieldsTable::getTableName();

        $suppress = $wpdb->suppress_errors(true);
        // A JSON list stores the path with escaped slashes, so match both spellings.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT ef.id, ef.fieldValue FROM {$entryFields} ef LEFT JOIN {$fields} f ON f.id = ef.fieldId
              WHERE ef.id > %d AND (f.id IS NULL OR f.type = %s) AND ef.fieldValue LIKE %s
              ORDER BY ef.id ASC LIMIT %d",
            $lastId,
            UploadedFileStoredValue::FIELD_TYPE,
            '%ivyforms%entry%',
            $limit
        ), ARRAY_A);
        $failed = $wpdb->last_error !== '';
        $wpdb->suppress_errors($suppress);

        return $failed || !is_array($rows) ? null : $rows;
    }

    /**
     * @param mixed $storedValue
     * @return array<string, true>
     */
    private static function namesIn($storedValue): array
    {
        $prefix = SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY . '/';
        $names = [];
        foreach (UploadedFileStoredValue::extract($storedValue) as $file) {
            $relative = UploadedFilePath::entryRelativePath($file['url']);
            $name = $relative !== null ? substr($relative, strlen($prefix)) : '';
            if ($name !== '' && strpos($name, '/') === false) {
                $names[$name] = true;
            }
        }

        return $names;
    }
}
