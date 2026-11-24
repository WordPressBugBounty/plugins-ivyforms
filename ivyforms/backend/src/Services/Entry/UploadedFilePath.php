<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

use IvyForms\Services\Submission\SubmissionUploadDirectoryFilter;
use IvyForms\Services\Submission\UploadedFileDirectoryGuard;
use IvyForms\Services\Submission\UploadedFileDirectoryProtection;

/**
 * Maps a stored entry upload URL to its file on disk.
 *
 * Entry uploads keep the URL path `uploads/ivyforms/entry/<name>` and live in private
 * storage outside the document root. A file the legacy import has not moved yet is
 * still found in the public `uploads/ivyforms/entry` directory. Nothing outside those
 * two directories is ever resolved, so a URL can never reach another file under uploads,
 * and neither are the folders' own files (dot files such as `.ivyforms-owner`, the deny
 * files), which no upload is named like.
 */
final class UploadedFilePath
{
    /**
     * Absolute path of the entry upload a URL points to, or null when the URL is not an
     * entry upload or the file does not exist.
     */
    public static function fromUploadUrl(string $url): ?string
    {
        $relative = self::entryRelativePath($url);

        return $relative !== null ? self::fromEntryRelativePath($relative) : null;
    }

    /**
     * `ivyforms/entry/<name>` for a URL under the uploads base URL path, decoded once.
     * Null for any other URL and for names with `%`, backslashes, empty segments or a
     * segment that starts with a dot.
     *
     * The host does not count: a site served under several hosts (a staging copy, a
     * tunnel, a domain per language) stores the one the visitor used. It is no check
     * either, because a URL typed into a value can carry this site's host just as well;
     * what may be read is decided by the field the value is in (UploadedFileEntryFields).
     */
    public static function entryRelativePath(string $url): ?string
    {
        if ($url === '') {
            return null;
        }

        $baseUrl = self::uploadsBaseUrl();
        if ($baseUrl === null) {
            return null;
        }

        $urlPath = (string) wp_parse_url($url, PHP_URL_PATH);
        $basePath = untrailingslashit((string) wp_parse_url($baseUrl, PHP_URL_PATH));
        if ($urlPath === '' || $basePath === '' || strpos($urlPath, $basePath . '/') !== 0) {
            return null;
        }

        $relative = rawurldecode(ltrim(substr($urlPath, strlen($basePath)), '/'));

        return self::isEntryRelativePath($relative) ? $relative : null;
    }

    /**
     * Absolute path for an `ivyforms/entry/<name>` path: private storage first, then the
     * legacy public entry directory.
     */
    public static function fromEntryRelativePath(string $relative): ?string
    {
        if (!self::isEntryRelativePath($relative)) {
            return null;
        }

        $name = substr($relative, strlen(SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY) + 1);

        $private = UploadedFileDirectoryGuard::storageDirectory();
        $path = $private !== null ? self::fileInside($private, $name) : null;
        if ($path !== null) {
            return $path;
        }

        $legacy = SubmissionUploadDirectoryFilter::legacyEntryDirectory();

        return $legacy !== null ? self::fileInside($legacy, $name) : null;
    }

    public static function isEntryRelativePath(string $relative): bool
    {
        $prefix = SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY . '/';
        if (strpos($relative, $prefix) !== 0 || strpbrk($relative, "%\\\0") !== false) {
            return false;
        }

        foreach (explode('/', $relative) as $segment) {
            // Also `.` and `..`. WordPress trims leading dots from upload names.
            if ($segment === '' || $segment[0] === '.') {
                return false;
            }
        }

        return !in_array(strtolower(basename($relative)), UploadedFileDirectoryProtection::FILE_NAMES, true);
    }

    /**
     * A name an upload can have in an entry folder: no subfolder, and nothing
     * isEntryRelativePath() rejects (the folder's own dot and deny files).
     */
    public static function isEntryFileName(string $name): bool
    {
        return strpos($name, '/') === false
            && self::isEntryRelativePath(SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY . '/' . $name);
    }

    private static function fileInside(string $directory, string $name): ?string
    {
        $base = realpath($directory);
        $candidate = realpath(trailingslashit($directory) . $name);
        if ($base === false || $candidate === false || !is_file($candidate)) {
            return null;
        }

        $prefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        return strpos($candidate, $prefix) === 0 ? $candidate : null;
    }

    private static function uploadsBaseUrl(): ?string
    {
        $uploads = wp_upload_dir(null, false);
        if (!is_array($uploads) || empty($uploads['baseurl'])) {
            return null;
        }

        return (string) $uploads['baseurl'];
    }
}
