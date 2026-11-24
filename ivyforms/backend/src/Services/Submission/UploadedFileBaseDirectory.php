<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

/**
 * The base directory that holds each site's private upload folder (UploadedFileDirectoryGuard).
 */
final class UploadedFileBaseDirectory
{
    private const NEXT_TO_WEB_ROOT = 'ivyforms-private';

    /**
     * `IVYFORMS_PRIVATE_UPLOADS_DIR` or the `ivyforms/uploads/private_directory` filter;
     * null when neither names one.
     */
    public static function configured(): ?string
    {
        $directory = defined('IVYFORMS_PRIVATE_UPLOADS_DIR') ? (string) constant('IVYFORMS_PRIVATE_UPLOADS_DIR') : '';

        /**
         * Base directory for private entry uploads, outside the document root. Empty keeps
         * the default next to the document root.
         *
         * @param string $directory
         */
        $directory = apply_filters('ivyforms/uploads/private_directory', $directory);

        return is_string($directory) && trim($directory) !== '' ? untrailingslashit(trim($directory)) : null;
    }

    /**
     * The default, `ivyforms-private` next to the document root; null when the request
     * names no document root (WP-CLI).
     */
    public static function nextToWebRoot(): ?string
    {
        $webRoot = UploadedFileWebRoot::path();

        return $webRoot !== null && dirname($webRoot) !== $webRoot
            ? dirname($webRoot) . '/' . self::NEXT_TO_WEB_ROOT
            : null;
    }
}
