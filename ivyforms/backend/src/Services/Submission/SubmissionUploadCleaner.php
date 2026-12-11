<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Common\Helpers\TrashQueryHelper;
use IvyForms\Services\Entry\UploadedFileAccessFeature;
use IvyForms\Services\Entry\UploadedFilePath;
use IvyForms\Services\InstallActions\DB\EntryField\EntryFieldsTable;
use IvyForms\Services\InstallActions\DB\Field\FieldsTable;

/**
 * Removes the files IvyForms stored for entries that are deleted for good, so a permanent delete
 * also removes "uploaded files stored on the server" (IVY-1544).
 *
 * Called from EntryTrashManager::permanentlyDeleteEntries(), which a form's permanent delete goes
 * through for its entries too. Only while Trash is on: before that, Delete keeps files as it always has.
 *
 * A stored value is visitor input (a file-upload value can arrive as a plain URL), so a URL alone
 * never decides what is deleted. Only two kinds of file go:
 * - a file under `uploads/ivyforms/entry` (file-upload's IvyForms folder, signature, rich text images),
 *   resolved with realpath so `..` cannot step out of it. While file access permissions are on
 *   (IVY-1551), a file-upload field's files live in private storage outside the uploads tree and
 *   are found there first ({@see UploadedFilePath});
 * - a Media Library attachment that IvyForms itself created for a file-upload field
 *   ({@see SubmissionUploadMediaRegistrar::ENTRY_UPLOAD_META_KEY}).
 * Anything else a value points at stays, as does a file another entry still points at, and an
 * attachment a post uses ({@see SubmissionUploadPostAttachments}).
 */
final class SubmissionUploadCleaner
{
    private const ENTRY_UPLOADS_PATH = '/ivyforms/entry/';

    /**
     * File names per reference lookup, so one `LIKE` list stays bounded.
     */
    private const REFERENCE_CHUNK_SIZE = 50;

    /**
     * @param mixed $entryIds IDs of the entries about to be deleted
     * @param SubmissionUploadPostAttachments $postAttachments Keeps the attachments a post uses
     */
    public static function deleteEntryUploads($entryIds, SubmissionUploadPostAttachments $postAttachments): void
    {
        if (!is_array($entryIds) || !TrashQueryHelper::isTrashEnabled()) {
            return;
        }

        $entryIds = TrashQueryHelper::normalizeIds($entryIds);
        if ($entryIds === []) {
            return;
        }

        $uploads = wp_upload_dir(null, false);
        if (!empty($uploads['error'])) {
            return;
        }

        $files = $postAttachments->withoutUsedByPosts(
            self::ownedFiles(self::uploadedUrls($entryIds), $uploads)
        );
        if ($files === []) {
            return;
        }

        $fileNames  = array_values(array_unique(array_map('basename', array_keys($files))));
        $referenced = self::referencedElsewhere($fileNames, $entryIds);

        foreach ($files as $file => $attachmentId) {
            if (isset($referenced[basename($file)])) {
                continue;
            }

            if ($attachmentId > 0) {
                wp_delete_attachment($attachmentId, true);
                continue;
            }

            wp_delete_file($file);
        }
    }

    /**
     * @param list<int> $entryIds
     * @return array<string, bool> URL => whether a file-upload field holds it
     */
    private static function uploadedUrls(array $entryIds): array
    {
        global $wpdb;

        $entryFields = EntryFieldsTable::getTableName();
        $fields      = FieldsTable::getTableName();
        $rows        = $wpdb->get_results($wpdb->prepare(
            "SELECT ef.fieldValue, f.type FROM {$entryFields} ef
             LEFT JOIN {$fields} f ON f.id = ef.fieldId
             WHERE ef.entryId IN (" . self::placeholders($entryIds) . ')',
            ...$entryIds
        ), ARRAY_A);

        $urls = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $value         = (string) $row['fieldValue'];
            $isUploadField = ($row['type'] ?? '') === 'file-upload';
            foreach ($isUploadField ? self::urlsFromValue($value) : self::entryUploadUrlsIn($value) as $url) {
                $urls[$url] = ($urls[$url] ?? false) || $isUploadField;
            }
        }

        return $urls;
    }

    /**
     * Images a field saved to `uploads/ivyforms/entry` (signature, rich text), as a plain URL,
     * inside HTML, or in JSON with escaped slashes.
     *
     * @return list<string>
     */
    private static function entryUploadUrlsIn(string $value): array
    {
        $value = str_replace('\\/', '/', $value);
        if (strpos($value, self::ENTRY_UPLOADS_PATH) === false) {
            return [];
        }

        preg_match_all('#https?://[^\s"\'<>()]+#i', $value, $matches);

        return array_values(array_filter($matches[0], static function (string $url): bool {
            return strpos((string) wp_parse_url($url, PHP_URL_PATH), self::ENTRY_UPLOADS_PATH) !== false;
        }));
    }

    /**
     * One URL, or JSON (several files, repeater groups) holding URLs at any depth.
     *
     * @return list<string>
     */
    private static function urlsFromValue(string $value): array
    {
        $decoded = json_decode($value, true);
        if (!is_array($decoded)) {
            $decoded = [$value];
        }

        $urls = [];
        array_walk_recursive($decoded, static function ($item) use (&$urls): void {
            if (is_string($item) && filter_var($item, FILTER_VALIDATE_URL)) {
                $urls[] = $item;
            }
        });

        return $urls;
    }

    /**
     * Keep only the files IvyForms stored (see the class docblock).
     *
     * @param array<string, bool> $urls URL => whether a file-upload field holds it
     * @param array<string, mixed> $uploads {@see wp_upload_dir()}
     * @return array<string, int> Real file path => attachment ID, 0 for a plain file
     */
    public static function ownedFiles(array $urls, array $uploads): array
    {
        $files = [];
        $privateStorage = UploadedFileAccessFeature::isEnabled();
        foreach ($urls as $url => $fromUploadField) {
            $entryUpload = $fromUploadField && $privateStorage ? UploadedFilePath::fromUploadUrl((string) $url) : null;
            if ($entryUpload !== null) {
                $files[$entryUpload] = 0;
                continue;
            }

            $file = self::localPath((string) $url, $uploads);
            if ($file === null) {
                continue;
            }

            if (self::isInEntryDirectory($file, $uploads)) {
                $files[$file] = 0;
                continue;
            }

            $attachmentId = $fromUploadField ? self::ivyformsAttachmentId($file, $uploads) : 0;
            if ($attachmentId > 0) {
                $files[$file] = $attachmentId;
            }
        }

        return $files;
    }

    /**
     * Maps an uploads URL to its file by path, so a changed site host still matches.
     * Null for a URL outside the uploads directory or a file that is already gone.
     *
     * @param array<string, mixed> $uploads
     */
    private static function localPath(string $url, array $uploads): ?string
    {
        $basePath = rtrim((string) wp_parse_url((string) $uploads['baseurl'], PHP_URL_PATH), '/') . '/';
        $urlPath  = rawurldecode((string) wp_parse_url($url, PHP_URL_PATH));
        if (strpos($urlPath, $basePath) !== 0) {
            return null;
        }

        $baseDir = realpath((string) $uploads['basedir']);
        $file    = realpath((string) $uploads['basedir'] . '/' . substr($urlPath, strlen($basePath)));
        if ($baseDir === false || $file === false || strpos($file, $baseDir . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }

        return is_file($file) ? $file : null;
    }

    /**
     * Inside `uploads/ivyforms/entry` after realpath, and not its `.htaccess` script guard.
     *
     * @param array<string, mixed> $uploads
     */
    private static function isInEntryDirectory(string $file, array $uploads): bool
    {
        $entryDir = realpath((string) $uploads['basedir'] . rtrim(self::ENTRY_UPLOADS_PATH, '/'));
        if ($entryDir === false || strpos($file, $entryDir . DIRECTORY_SEPARATOR) !== 0) {
            return false;
        }

        return strpos(basename($file), '.') !== 0;
    }

    /**
     * The attachment IvyForms created for this file, 0 for any other Media Library item.
     *
     * @param array<string, mixed> $uploads
     */
    private static function ivyformsAttachmentId(string $file, array $uploads): int
    {
        global $wpdb;

        $baseDir  = (string) realpath((string) $uploads['basedir']);
        $relative = ltrim(substr($file, strlen($baseDir)), '/\\');

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT attached.post_id FROM {$wpdb->postmeta} attached
             INNER JOIN {$wpdb->postmeta} owner
                ON owner.post_id = attached.post_id AND owner.meta_key = %s
             WHERE attached.meta_key = '_wp_attached_file' AND attached.meta_value = %s
             LIMIT 1",
            SubmissionUploadMediaRegistrar::ENTRY_UPLOAD_META_KEY,
            $relative
        ));
    }

    /**
     * File names another entry still holds, by name, which reads the same in a plain URL and in
     * JSON with escaped slashes. One query per chunk of names instead of one per file.
     *
     * @param list<string> $fileNames
     * @param list<int> $entryIds Entries being deleted
     * @return array<string, true>
     */
    public static function referencedElsewhere(array $fileNames, array $entryIds): array
    {
        global $wpdb;

        $entryFields = EntryFieldsTable::getTableName();
        $referenced  = [];
        foreach (array_chunk($fileNames, self::REFERENCE_CHUNK_SIZE) as $chunk) {
            $likes  = implode(' OR ', array_fill(0, count($chunk), 'fieldValue LIKE %s'));
            $values = $wpdb->get_col($wpdb->prepare(
                "SELECT fieldValue FROM {$entryFields}
                 WHERE ({$likes}) AND entryId NOT IN (" . self::placeholders($entryIds) . ')',
                ...array_merge(
                    array_map(static function (string $fileName) use ($wpdb): string {
                        return '%' . $wpdb->esc_like($fileName) . '%';
                    }, $chunk),
                    $entryIds
                )
            ));

            // When the lookup fails, keep every file of the chunk rather than guess.
            $failed = $wpdb->last_error !== '';
            foreach ($chunk as $fileName) {
                if ($failed || self::anyValueContains((array) $values, $fileName)) {
                    $referenced[$fileName] = true;
                }
            }
        }

        return $referenced;
    }

    /**
     * @param array<mixed> $values
     */
    private static function anyValueContains(array $values, string $needle): bool
    {
        foreach ($values as $value) {
            if (strpos((string) $value, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<int> $ids
     */
    private static function placeholders(array $ids): string
    {
        return implode(',', array_fill(0, count($ids), '%d'));
    }
}
