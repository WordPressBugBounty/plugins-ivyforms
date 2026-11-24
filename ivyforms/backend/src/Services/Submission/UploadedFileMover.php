<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

/**
 * Moves and deletes entry upload files (UploadedFileLegacyImporter, UploadedFilePublicRestore,
 * uninstall).
 */
final class UploadedFileMover
{
    /**
     * rename() only for a file with the owner and group PHP runs as. Across mount points
     * (even two bind mounts of one disk) PHP's rename() copies and then sets the file's
     * owner and group, which warns (on screen with display_errors, breaking that admin
     * page's redirect) for a file of another user; a plain copy does not.
     */
    public static function move(string $from, string $to): bool
    {
        if (self::ownedByProcess($from, dirname($to)) && is_writable(dirname($from)) && rename($from, $to)) {
            return true;
        }

        if (!is_readable($from) || !copy($from, $to)) {
            return false;
        }

        self::delete($from);

        return is_file($to) && !is_file($from);
    }

    /**
     * Whether the file belongs to the user and group PHP runs as. Without the posix
     * extension (Windows) the target folder's owner and group stand in for them.
     */
    private static function ownedByProcess(string $file, string $directory): bool
    {
        $fileOwner = fileowner($file);
        $fileGroup = filegroup($file);
        $processOwner = function_exists('posix_geteuid') ? posix_geteuid() : fileowner($directory);
        $processGroup = function_exists('posix_getegid') ? posix_getegid() : filegroup($directory);

        return $fileOwner !== false
            && $fileGroup !== false
            && $fileOwner === $processOwner
            && $fileGroup === $processGroup;
    }

    /**
     * Deletes a directory with everything in it and says whether it is gone. A symbolic
     * link is removed, not followed. Subdirectories go first: when one of them cannot be
     * deleted, the files of this directory (the owner and deny files of a site folder)
     * stay, so the rest is still protected and can be found and deleted later.
     */
    public static function deleteDirectory(string $directory): bool
    {
        if (is_link($directory) || !is_dir($directory)) {
            return false;
        }

        $paths = self::children($directory);
        if (!self::deleteSubdirectories($paths)) {
            return false;
        }

        foreach ($paths as $path) {
            if (file_exists($path) || is_link($path)) {
                self::delete($path);
            }
        }

        return self::children($directory) === [] && rmdir($directory);
    }

    /**
     * @return array<int, string> Paths of everything in the directory
     */
    private static function children(string $directory): array
    {
        $names = scandir($directory);
        $paths = [];
        foreach (array_diff(is_array($names) ? $names : [], ['.', '..']) as $name) {
            $paths[] = $directory . '/' . $name;
        }

        return $paths;
    }

    /**
     * @param array<int, string> $paths
     */
    private static function deleteSubdirectories(array $paths): bool
    {
        foreach ($paths as $path) {
            if (is_dir($path) && !is_link($path) && !self::deleteDirectory($path)) {
                return false;
            }
        }

        return true;
    }

    public static function sameContents(string $left, string $right): bool
    {
        $leftHash = hash_file('sha256', $left);
        $rightHash = hash_file('sha256', $right);

        return is_string($leftHash) && $leftHash !== '' && $leftHash === $rightHash;
    }

    /**
     * Adds $name to the list file $listFile (one name per line) unless it is listed already.
     */
    public static function listName(string $listFile, string $name): void
    {
        if (in_array($name, self::listedNames($listFile), true)) {
            return;
        }

        file_put_contents($listFile, $name . "\n", FILE_APPEND | LOCK_EX);
    }

    /**
     * @return list<string>
     */
    public static function listedNames(string $listFile): array
    {
        $contents = is_file($listFile) ? file_get_contents($listFile) : '';

        return is_string($contents) && $contents !== ''
            ? array_values(array_filter(explode("\n", $contents), static function (string $line): bool {
                return $line !== '';
            }))
            : [];
    }

    public static function delete(string $path): void
    {
        if (function_exists('wp_delete_file')) {
            wp_delete_file($path);
            return;
        }

        unlink($path);
    }
}
