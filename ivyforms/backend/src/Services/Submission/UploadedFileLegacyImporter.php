<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Services\Entry\UploadedFilePath;

/**
 * Moves entry uploads that were previously stored in the public uploads tree: the files
 * that File Upload values of saved entries point to. Other files in that directory stay
 * (UploadedFileLegacyReferences), and so do uploads no entry refers to any more.
 *
 * The entries are read in id order, a few seconds per request (UploadedFileMoveRun);
 * `.legacy-import-cursor` in private storage remembers the last entry field row done, and
 * `.legacy-imported` marks the end. Until a file has moved, the download routes still
 * find it in the public directory (UploadedFilePath). UploadedFilePublicRestore is the
 * way back.
 */
final class UploadedFileLegacyImporter
{
    public const RETRY_TRANSIENT = 'ivyforms_legacy_upload_import_retry';

    private const DONE_MARKER = '.legacy-imported';

    private const CURSOR_FILE = '.legacy-import-cursor';

    private const COLLISIONS_FILE = '.legacy-collisions';

    private const ROWS_PER_QUERY = 100;

    /**
     * Moves the next batch of legacy uploads. A file that could not be moved (permissions,
     * disk) is tried again in the next pass over the entries, at most hourly, like a run
     * that could not read the entries; a name that already exists in private storage with
     * other contents stays where it is and is listed in `.legacy-collisions`.
     */
    public static function import(string $storage): void
    {
        if (
            self::isDone($storage)
            || !function_exists('wp_upload_dir')
            || get_transient(self::RETRY_TRANSIENT) !== false
        ) {
            return;
        }

        UploadedFileMoveRun::run(
            self::RETRY_TRANSIENT,
            static function (callable $hasTimeLeft) use ($storage): string {
                // The request that held the lock may have finished the move meanwhile.
                clearstatcache(true, $storage . '/' . self::DONE_MARKER);

                return self::isDone($storage) ? UploadedFileMoveRun::DONE : self::importBatch($storage, $hasTimeLeft);
            }
        );
    }

    /**
     * Forgets the import, so it starts over from the first entry the next time file access
     * permissions are on (the way back moved the files out again).
     */
    public static function reset(string $storage): void
    {
        foreach ([self::DONE_MARKER, self::CURSOR_FILE] as $name) {
            if (is_file($storage . '/' . $name)) {
                UploadedFileMover::delete($storage . '/' . $name);
            }
        }
    }

    private static function isDone(string $storage): bool
    {
        return is_file($storage . '/' . self::DONE_MARKER);
    }

    /**
     * @param callable(): bool $hasTimeLeft
     */
    private static function importBatch(string $storage, callable $hasTimeLeft): string
    {
        UploadedFilePublicRestore::reset($storage);

        $legacy = self::legacyPublicDirectory($storage);
        if ($legacy === null) {
            return self::finish($storage);
        }

        $cursor = self::readCursor($storage);
        do {
            $rows = UploadedFileLegacyReferences::rowsAfter($cursor['after'], self::ROWS_PER_QUERY);
            if ($rows === null) {
                self::writeCursor($storage, $cursor);

                return UploadedFileMoveRun::RETRY;
            }

            foreach ($rows as $row) {
                foreach ($row['names'] as $name) {
                    if (!self::relocate($legacy, $storage, $name)) {
                        $cursor['failed'] = true;
                    }
                }

                $cursor['after'] = $row['id'];
                if (!$hasTimeLeft()) {
                    self::writeCursor($storage, $cursor);

                    return UploadedFileMoveRun::MORE;
                }
            }

            $hasMoreRows = count($rows) === self::ROWS_PER_QUERY;
        } while ($hasMoreRows);

        if ($cursor['failed']) {
            // The next pass, an hour from now, starts from the first entry again.
            self::writeCursor($storage, ['after' => 0, 'failed' => false]);

            return UploadedFileMoveRun::RETRY;
        }

        return self::finish($storage);
    }

    private static function finish(string $storage): string
    {
        file_put_contents($storage . '/' . self::DONE_MARKER, '1');
        if (is_file($storage . '/' . self::CURSOR_FILE)) {
            UploadedFileMover::delete($storage . '/' . self::CURSOR_FILE);
        }

        return UploadedFileMoveRun::DONE;
    }

    /**
     * @return array{after: int, failed: bool}
     */
    private static function readCursor(string $storage): array
    {
        $path = $storage . '/' . self::CURSOR_FILE;
        $cursor = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return [
            'after'  => is_array($cursor) && is_int($cursor['after'] ?? null) ? max(0, $cursor['after']) : 0,
            'failed' => is_array($cursor) && ($cursor['failed'] ?? false) === true,
        ];
    }

    /**
     * @param array{after: int, failed: bool} $cursor
     */
    private static function writeCursor(string $storage, array $cursor): void
    {
        file_put_contents($storage . '/' . self::CURSOR_FILE, (string) wp_json_encode($cursor), LOCK_EX);
    }

    private static function legacyPublicDirectory(string $storage): ?string
    {
        $directory = SubmissionUploadDirectoryFilter::legacyEntryDirectory();
        $resolved = $directory !== null ? realpath($directory) : false;
        if (!is_string($resolved) || !is_dir($resolved) || $resolved === $storage) {
            return null;
        }

        return $resolved;
    }

    private static function relocate(string $fromDir, string $toDir, string $name): bool
    {
        if (!UploadedFilePath::isEntryFileName($name)) {
            return true;
        }

        $from = $fromDir . '/' . $name;
        if (!is_file($from)) {
            return true;
        }

        $to = $toDir . '/' . $name;
        if (!is_file($to)) {
            return UploadedFileMover::move($from, $to);
        }

        if (UploadedFileMover::sameContents($from, $to)) {
            UploadedFileMover::delete($from);
            clearstatcache(true, $from);
            if (is_file($from)) {
                UploadedFileMover::listName($toDir . '/' . self::COLLISIONS_FILE, $name);
            }

            return true;
        }

        // Another upload already owns this name in private storage: leave the legacy file
        // public where it is and list it, instead of retrying it on every run.
        UploadedFileMover::listName($toDir . '/' . self::COLLISIONS_FILE, $name);

        return true;
    }
}
