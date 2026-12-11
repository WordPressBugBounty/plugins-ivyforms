<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Services\Entry\UploadedFileAccessFeature;

/**
 * Stores entry uploads outside the document root.
 *
 * Nginx ignores .htaccess, so a file under the public uploads tree is directly
 * readable. Uploads are accepted only when PHP can create a directory whose
 * real path is outside that document root.
 *
 * By default that is `ivyforms-private/<blog id>-<key>/ivyforms/entry` next to the
 * document root, with a random key per site (UploadedFileStorageKey) and deny-all files
 * (UploadedFileDirectoryProtection). Where that does not persist (a container that only
 * mounts the web root, or deploys into a new release folder each time),
 * `IVYFORMS_PRIVATE_UPLOADS_DIR` in wp-config.php or the
 * `ivyforms/uploads/private_directory` filter names another base directory outside the
 * document root.
 */
final class UploadedFileDirectoryGuard
{
    /** @var array<int, string|null> Per blog id, so switch_to_blog() gets that site's folder */
    private static $storageDirectories = [];

    /** One batch per request: a cron request runs ensure() on init and for the continue event. */
    private static bool $movedThisRequest = false;

    public static function acceptsUploads(): bool
    {
        return self::storageDirectory() !== null;
    }

    /**
     * Absolute directory for new entry uploads, or null when it cannot be
     * placed outside the document root.
     */
    public static function storageDirectory(): ?string
    {
        $blogId = self::blogId();
        if (!array_key_exists($blogId, self::$storageDirectories)) {
            self::$storageDirectories[$blogId] = self::createStorageDirectory($blogId);
        }

        return self::$storageDirectories[$blogId];
    }

    /**
     * Whether this request can find the private uploads this site may hold. WP-CLI names no
     * document root, so without a configured base directory the default location next to it
     * is unknown there. A site that never stored uploads privately has nothing to find.
     */
    public static function canLocateStorage(): bool
    {
        return !UploadedFileStorageKey::hasKey()
            || UploadedFileBaseDirectory::configured() !== null
            || UploadedFileWebRoot::path() !== null;
    }

    /**
     * This site's folder (`<blog id>-<key>`), or null when uploads cannot be stored.
     */
    public static function siteDirectory(): ?string
    {
        $storage = self::storageDirectory();

        return $storage !== null ? self::blogDirectory($storage) : null;
    }

    /**
     * Deletes this site's private uploads when the plugin's data is deleted on uninstall,
     * only a folder whose owner file names this site. Call it before the key option is
     * deleted, and keep that option when this returns false: the folder is still there
     * (something in it could not be deleted, or WP-CLI runs without a document root so
     * the default location is unknown) and the key is what finds it again. The reason is
     * logged.
     */
    public static function deleteSiteFolder(): bool
    {
        if (!UploadedFileStorageKey::hasKey()) {
            return true;
        }

        $baseDirectory = UploadedFileBaseDirectory::configured() ?? UploadedFileBaseDirectory::nextToWebRoot();
        if ($baseDirectory === null) {
            error_log(
                'IvyForms: uploaded entry files were not deleted on uninstall, because the private uploads folder '
                . 'next to the document root is unknown in this request (WP-CLI). Delete it by hand.'
            );

            return false;
        }

        $blogId = self::blogId();
        $folder = UploadedFileStorageKey::ownedFolder($baseDirectory, $blogId);
        if ($folder === null) {
            return true;
        }

        unset(self::$storageDirectories[$blogId]);
        if (!UploadedFileMover::deleteDirectory($folder)) {
            error_log(sprintf('IvyForms: could not delete all uploaded entry files in %s on uninstall.', $folder));

            return false;
        }

        if (UploadedFileBaseDirectory::configured() === null) {
            UploadedFileDirectoryProtection::removeFromEmptyDirectory($baseDirectory);
        }

        return true;
    }

    /**
     * Creates the private directory and moves legacy public uploads into it, on admin and
     * cron requests, one batch at a time. While file access permissions are off, moves
     * this site's private uploads back to the public directory instead.
     */
    public static function ensure(): void
    {
        // Visitor and admin-ajax requests never pay for moving files; admin pages, cron and
        // activation do.
        if (self::$movedThisRequest || wp_doing_ajax() || !(is_admin() || wp_doing_cron())) {
            return;
        }

        self::$movedThisRequest = true;
        if (!UploadedFileAccessFeature::isEnabled()) {
            $existing = self::existingStorageDirectory();
            if ($existing !== null) {
                UploadedFilePublicRestore::restore($existing);
            }

            return;
        }

        $storage = self::storageDirectory();
        if ($storage === null) {
            return;
        }

        UploadedFileStorageKey::warnIfOwnedElsewhere(self::blogDirectory($storage));
        UploadedFileLegacyImporter::import($storage);
    }

    /**
     * This site's entry folder when it exists and its owner file names this site; never
     * creates a key or a folder. Null on a site that never stored uploads privately.
     */
    private static function existingStorageDirectory(): ?string
    {
        if (!UploadedFileStorageKey::hasKey()) {
            return null;
        }

        $baseDirectory = UploadedFileBaseDirectory::configured() ?? UploadedFileBaseDirectory::nextToWebRoot();
        $folder = $baseDirectory !== null ? UploadedFileStorageKey::ownedFolder($baseDirectory, self::blogId()) : null;
        if ($folder === null) {
            return null;
        }

        $storage = realpath($folder . '/' . SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY);

        return is_string($storage) ? $storage : null;
    }

    /**
     * The site folder (`<blog id>-<key>`) of an entry folder (`<blog id>-<key>/ivyforms/entry`).
     */
    private static function blogDirectory(string $storage): string
    {
        return dirname($storage, substr_count(SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY, '/') + 1);
    }

    private static function createStorageDirectory(int $blogId): ?string
    {
        if (!function_exists('wp_mkdir_p')) {
            return null;
        }

        $webRoot = UploadedFileWebRoot::path();
        $configured = UploadedFileBaseDirectory::configured();
        if ($configured !== null) {
            return self::prepareConfiguredPath($configured, $webRoot, $blogId);
        }

        if ($webRoot === null) {
            return null;
        }

        return self::prepareStoragePath($webRoot, $blogId);
    }

    /**
     * A configured base directory, checked against the document root when it is known
     * (WP-CLI and cron may not have one).
     */
    private static function prepareConfiguredPath(string $baseDirectory, ?string $webRoot, int $blogId): ?string
    {
        // The configured directory belongs to the site owner; the deny files go into the
        // site's own folder below it.
        $blogDirectory = $baseDirectory . '/' . UploadedFileStorageKey::folderName($baseDirectory, $blogId);
        $directory = $blogDirectory . '/' . SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY;
        if (!wp_mkdir_p($directory)) {
            return null;
        }

        UploadedFileStorageKey::markOwner($blogDirectory);
        UploadedFileDirectoryProtection::protect($blogDirectory, $directory);

        if ($webRoot !== null) {
            return self::resolvedOutsideWebRoot($directory, $webRoot);
        }

        $resolved = realpath($directory);

        return is_string($resolved) ? $resolved : null;
    }

    private static function prepareStoragePath(string $webRoot, int $blogId): ?string
    {
        $baseDirectory = UploadedFileBaseDirectory::nextToWebRoot();
        if ($baseDirectory === null) {
            return null;
        }

        $blogDirectory = $baseDirectory . '/' . UploadedFileStorageKey::folderName($baseDirectory, $blogId);
        $directory = $blogDirectory . '/' . SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY;
        if (!wp_mkdir_p($directory)) {
            return null;
        }

        UploadedFileStorageKey::markOwner($blogDirectory);
        UploadedFileDirectoryProtection::protect($baseDirectory, $directory);

        return self::resolvedOutsideWebRoot($directory, $webRoot);
    }

    private static function blogId(): int
    {
        $blogId = function_exists('get_current_blog_id') ? (int) get_current_blog_id() : 1;

        return $blogId > 0 ? $blogId : 1;
    }

    private static function resolvedOutsideWebRoot(string $directory, string $webRoot): ?string
    {
        $resolved = realpath($directory);
        $root = rtrim($webRoot, '/\\');
        if (!is_string($resolved) || rtrim($resolved, '/\\') === $root) {
            return null;
        }

        if (strpos(rtrim($resolved, '/\\') . '/', $root . '/') === 0) {
            return null;
        }

        return $resolved;
    }
}
