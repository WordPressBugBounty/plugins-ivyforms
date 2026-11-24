<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Common\Upload\UploadFileExtensionPolicy;
use IvyForms\Services\Entry\UploadedFileAccessFeature;

/**
 * Redirects form submission file uploads to the IvyForms entry folder.
 */
final class SubmissionUploadDirectoryFilter
{
    public const ENTRY_DIRECTORY = 'ivyforms/entry';

    private const ENTRY_SUBDIR = '/' . self::ENTRY_DIRECTORY;

    private const GUARD_MARKER = '# IvyForms upload execution guard';

    /**
     * Block script execution for files already stored before CVE-2026-109384 was fixed.
     * Skips sites that have never created the entry directory.
     */
    public static function ensureEntryScriptGuard(): void
    {
        if (!function_exists('wp_upload_dir')) {
            return;
        }

        $uploads = wp_upload_dir(null, false);
        if (!is_array($uploads) || !empty($uploads['error']) || empty($uploads['basedir'])) {
            return;
        }

        $directory = (string) $uploads['basedir'] . self::ENTRY_SUBDIR;
        if (!is_dir($directory)) {
            return;
        }

        self::writeScriptGuard($directory);
    }

    public static function beginIvyformsEntryContext(): void
    {
        add_filter('upload_dir', [self::class, 'filterUploadDir'], 10, 1);
    }

    public static function endContext(): void
    {
        remove_filter('upload_dir', [self::class, 'filterUploadDir'], 10);
    }

    /**
     * @param array<string, string> $dirs
     *
     * @return array<string, string>
     */
    public static function filterUploadDir(array $dirs): array
    {
        if (!UploadedFileAccessFeature::isEnabled()) {
            return self::publicEntryDirectory($dirs);
        }

        $path = UploadedFileDirectoryGuard::storageDirectory();
        if ($path === null || empty($dirs['baseurl'])) {
            return $dirs;
        }

        $dirs['subdir'] = self::ENTRY_SUBDIR;
        $dirs['path'] = $path;
        $dirs['url'] = untrailingslashit((string) $dirs['baseurl']) . self::ENTRY_SUBDIR;

        return $dirs;
    }

    /**
     * A file name that is free in the private entry directory and in the legacy public
     * `uploads/ivyforms/entry` directory. Both share the URL path `uploads/ivyforms/entry/<name>`,
     * so a new private upload must not reuse the name of a legacy file that is still public
     * (for example one the legacy import could not move).
     *
     * Used as `unique_filename_callback` for uploads to private entry storage;
     * wp_unique_filename() passes the sanitized file name (with its extension) and the
     * extension on its own.
     */
    public static function uniqueEntryFilename(string $directory, string $name, string $extension): string
    {
        $legacy = self::legacyEntryDirectory();
        $stem = $extension !== '' && substr($name, -strlen($extension)) === $extension
            ? substr($name, 0, -strlen($extension))
            : $name;

        $candidate = $stem . $extension;
        for ($suffix = 1; self::nameTaken($candidate, $directory, $legacy); $suffix++) {
            $candidate = $stem . '-' . $suffix . $extension;
        }

        return $candidate;
    }

    private static function nameTaken(string $name, string $directory, ?string $legacyDirectory): bool
    {
        if (file_exists(trailingslashit($directory) . $name)) {
            return true;
        }

        return $legacyDirectory !== null && file_exists(trailingslashit($legacyDirectory) . $name);
    }

    /**
     * The public `uploads/ivyforms/entry` directory that held entry uploads before private storage.
     */
    public static function legacyEntryDirectory(): ?string
    {
        $uploads = wp_upload_dir(null, false);
        if (!is_array($uploads) || empty($uploads['basedir'])) {
            return null;
        }

        return (string) $uploads['basedir'] . self::ENTRY_SUBDIR;
    }

    /**
     * The public `uploads/ivyforms/entry` directory used while file access permissions are off.
     *
     * @param array<string, string> $dirs
     *
     * @return array<string, string>
     */
    private static function publicEntryDirectory(array $dirs): array
    {
        $dirs['subdir'] = self::ENTRY_SUBDIR;
        $dirs['path'] = $dirs['basedir'] . self::ENTRY_SUBDIR;
        $dirs['url'] = $dirs['baseurl'] . self::ENTRY_SUBDIR;

        wp_mkdir_p($dirs['path']);
        self::writeScriptGuard($dirs['path']);

        return $dirs;
    }

    private static function writeScriptGuard(string $directory): void
    {
        if ($directory === '' || !is_dir($directory)) {
            return;
        }

        $path = rtrim($directory, '/\\') . '/.htaccess';
        $contents = UploadFileExtensionPolicy::apacheScriptGuard();
        if (is_file($path)) {
            $existing = file_get_contents($path);
            if ($existing === $contents) {
                return;
            }
            if (!is_string($existing) || strpos($existing, self::GUARD_MARKER) === false) {
                return;
            }
        }

        $written = file_put_contents($path, $contents);
        if ($written === false) {
            // Keep accepting the upload. Operators still need a log line to fix the open directory.
            error_log(sprintf(
                'IvyForms: could not write the upload execution guard to %s. '
                . 'Fix directory permissions so existing files cannot be executed.',
                $path
            ));
        }
    }
}
