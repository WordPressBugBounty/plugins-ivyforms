<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use Exception;

/**
 * Names a site's private upload folder `<blog id>-<random key>`, so nobody can guess the
 * path in case the base directory is reachable from the web after all (a server that
 * ignores .htaccess).
 *
 * The key is stored per site. When the option is lost (a database restored without it),
 * the site's folder is found again by its owner file, which names the database and table
 * prefix, so a lost option does not adopt the folder of another install that shares the
 * base directory (cPanel addon domains next to public_html), unless both use the same
 * two. A copy that keeps the option (a cloned database) does
 * share the folder; admins then see a notice, and admin and cron requests log a warning.
 */
final class UploadedFileStorageKey
{
    public const OPTION = 'ivyforms_private_uploads_key';

    private const OWNER_FILE = '.ivyforms-owner';

    public const OWNER_FILE_NAME = self::OWNER_FILE;

    public const OWNER_WARNING_TRANSIENT = 'ivyforms_private_uploads_owner_warning';

    private const KEY_PATTERN = '/^[a-z0-9]{20}$/';

    public static function folderName(string $baseDirectory, int $blogId): string
    {
        $key = self::validKey(get_option(self::OPTION));

        return $blogId . '-' . ($key ?? self::storeKey($baseDirectory, $blogId));
    }

    /**
     * Writes the owner file into the site folder once, so a lost option finds the folder
     * again.
     */
    public static function markOwner(string $blogDirectory): void
    {
        UploadedFilePrivateFileWriter::writeIfMissing($blogDirectory . '/' . self::OWNER_FILE, self::ownerId());
    }

    /**
     * Whether the folder's owner file names another site (database or table prefix).
     */
    public static function isOwnedElsewhere(string $blogDirectory): bool
    {
        $owner = self::readOwner($blogDirectory);

        return $owner !== null && $owner !== self::ownerId();
    }

    /**
     * Logs, at most daily, when this site's folder belongs to another site: a copy of a
     * site keeps the option and writes into the original's folder. Admins also see
     * UploadedFileAdminNotices::renderOwnedElsewhereNotice().
     */
    public static function warnIfOwnedElsewhere(string $blogDirectory): void
    {
        if (!self::isOwnedElsewhere($blogDirectory) || get_transient(self::OWNER_WARNING_TRANSIENT) !== false) {
            return;
        }

        set_transient(self::OWNER_WARNING_TRANSIENT, 1, DAY_IN_SECONDS);
        error_log(sprintf(
            'IvyForms: the private uploads folder %s belongs to another site (database or table prefix). If this '
            . 'site is a copy, delete its %s option so it gets its own folder; if the database or prefix was '
            . 'renamed, delete the folder\'s %s file instead.',
            $blogDirectory,
            self::OPTION,
            self::OWNER_FILE
        ));
    }

    public static function hasKey(): bool
    {
        return self::validKey(get_option(self::OPTION)) !== null;
    }

    /**
     * This site's existing folder, only when its owner file names this site; null otherwise.
     * Never creates a key or a folder.
     */
    public static function ownedFolder(string $baseDirectory, int $blogId): ?string
    {
        $key = self::validKey(get_option(self::OPTION));
        if ($key === null) {
            return null;
        }

        $folder = $baseDirectory . '/' . $blogId . '-' . $key;

        return is_dir($folder) && !is_link($folder) && self::readOwner($folder) === self::ownerId() ? $folder : null;
    }

    /**
     * The first request that stores a key wins (INSERT IGNORE), so two first uploads at the
     * same time end up in one folder.
     */
    private static function storeKey(string $baseDirectory, int $blogId): string
    {
        global $wpdb;

        $candidate = self::ownedKey($baseDirectory, $blogId) ?? self::newKey();
        $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'yes')",
            self::OPTION,
            $candidate
        ));
        wp_cache_delete('notoptions', 'options');
        wp_cache_delete('alloptions', 'options');

        $stored = self::validKey($wpdb->get_var($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
            self::OPTION
        )));
        if ($stored !== null) {
            return $stored;
        }

        // The stored value is not a key (edited by hand): replace it.
        update_option(self::OPTION, $candidate, true);

        return $candidate;
    }

    /**
     * The key of an existing folder of this site, recognised by its owner file.
     */
    private static function ownedKey(string $baseDirectory, int $blogId): ?string
    {
        $prefix = $blogId . '-';
        $folders = glob($baseDirectory . '/' . $prefix . '*', GLOB_ONLYDIR);
        foreach (is_array($folders) ? $folders : [] as $folder) {
            $key = self::validKey(substr(basename($folder), strlen($prefix)));
            if ($key !== null && self::readOwner($folder) === self::ownerId()) {
                return $key;
            }
        }

        return null;
    }

    private static function readOwner(string $blogDirectory): ?string
    {
        $path = $blogDirectory . '/' . self::OWNER_FILE;
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }

        $owner = file_get_contents($path);

        return is_string($owner) ? trim($owner) : null;
    }

    /**
     * The database name and table prefix: unlike home_url(), not filtered (language
     * plugins, domain mapping) and the same on every request (http or https, cron,
     * WP-CLI). Not the database host: it changes with a hosting move (localhost to an
     * address, a new endpoint) and would disown the folder.
     */
    private static function ownerId(): string
    {
        global $wpdb;

        $database = defined('DB_NAME') ? (string) constant('DB_NAME') : '';

        return md5($database . '|' . $wpdb->prefix);
    }

    /**
     * Twenty lowercase hex characters. Not wp_generate_password(): the random_password
     * filter can change its characters or length.
     */
    private static function newKey(): string
    {
        try {
            return bin2hex(random_bytes(10));
        } catch (Exception $exception) {
            return substr(hash('sha256', uniqid((string) mt_rand(), true)), 0, 20);
        }
    }

    /**
     * @param mixed $key
     */
    private static function validKey($key): ?string
    {
        return is_string($key) && preg_match(self::KEY_PATTERN, $key) === 1 ? $key : null;
    }
}
