<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Services\Entry\UploadedFilePath;

/**
 * The way back from private storage: while file access permissions are off (the flag is
 * turned off, or before a downgrade to a version without them), the entry uploads in this
 * site's private folder move back to the public `uploads/ivyforms/entry` directory, where
 * their stored URLs point, so every link works again. Files uploaded while the permissions
 * were on move too. It runs a few seconds per admin page or cron run (UploadedFileMoveRun);
 * `.public-restored` in private storage marks the end. Turning the permissions on again
 * imports them again (UploadedFileLegacyImporter).
 *
 * A name the public directory already holds with other contents stays private and is
 * listed in `.restore-collisions`.
 */
final class UploadedFilePublicRestore
{
    public const RETRY_TRANSIENT = 'ivyforms_private_uploads_restore_retry';

    private const DONE_MARKER = '.public-restored';

    private const COLLISIONS_FILE = '.restore-collisions';

    public static function restore(string $storage): void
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
                clearstatcache(true, $storage . '/' . self::DONE_MARKER);

                return self::isDone($storage) ? UploadedFileMoveRun::DONE : self::restoreBatch($storage, $hasTimeLeft);
            }
        );
    }

    /**
     * Forgets the way back, so it runs again the next time file access permissions are off
     * (the import moved files into private storage again).
     */
    public static function reset(string $storage): void
    {
        foreach ([self::DONE_MARKER, self::COLLISIONS_FILE] as $name) {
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
    private static function restoreBatch(string $storage, callable $hasTimeLeft): string
    {
        UploadedFileLegacyImporter::reset($storage);

        $public = self::publicDirectory($storage);
        $names = $public !== null ? self::uploadNames($storage) : null;
        if ($public === null || $names === null) {
            return UploadedFileMoveRun::RETRY;
        }

        $failed = false;
        foreach ($names as $name) {
            if (!$hasTimeLeft()) {
                return UploadedFileMoveRun::MORE;
            }

            if (!self::moveBack($storage, $public, $name)) {
                $failed = true;
            }
        }

        if ($failed) {
            return UploadedFileMoveRun::RETRY;
        }

        file_put_contents($storage . '/' . self::DONE_MARKER, '1');

        return UploadedFileMoveRun::DONE;
    }

    /**
     * The uploads still in private storage, without the names listed as collisions; null
     * when the folder cannot be read.
     *
     * @return list<string>|null
     */
    private static function uploadNames(string $storage): ?array
    {
        $names = scandir($storage);
        if ($names === false) {
            return null;
        }

        $collisions = array_flip(UploadedFileMover::listedNames($storage . '/' . self::COLLISIONS_FILE));
        $uploads = [];
        foreach ($names as $name) {
            $name = (string) $name;
            if (
                !isset($collisions[$name])
                && UploadedFilePath::isEntryFileName($name)
                && is_file($storage . '/' . $name)
            ) {
                $uploads[] = $name;
            }
        }

        return $uploads;
    }

    /**
     * The public entry directory, created with its script guard when it is gone.
     */
    private static function publicDirectory(string $storage): ?string
    {
        $directory = SubmissionUploadDirectoryFilter::legacyEntryDirectory();
        if ($directory === null || !wp_mkdir_p($directory)) {
            return null;
        }

        SubmissionUploadDirectoryFilter::ensureEntryScriptGuard();
        $resolved = realpath($directory);

        return is_string($resolved) && $resolved !== $storage ? $resolved : null;
    }

    private static function moveBack(string $storage, string $public, string $name): bool
    {
        $from = $storage . '/' . $name;
        $to = $public . '/' . $name;
        if (!file_exists($to)) {
            return UploadedFileMover::move($from, $to);
        }

        if (is_file($to) && UploadedFileMover::sameContents($from, $to)) {
            UploadedFileMover::delete($from);
            clearstatcache(true, $from);

            return !is_file($from);
        }

        UploadedFileMover::listName($storage . '/' . self::COLLISIONS_FILE, $name);

        return true;
    }
}
