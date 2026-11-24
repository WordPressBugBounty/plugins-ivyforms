<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

/**
 * The served document root, which private upload storage must stay outside of.
 */
final class UploadedFileWebRoot
{
    /**
     * Null when the server does not name one (WP-CLI). ABSPATH is not a fallback: a
     * subdirectory install would place storage inside the real web root.
     */
    public static function path(): ?string
    {
        $documentRoot = filter_input(INPUT_SERVER, 'DOCUMENT_ROOT', FILTER_UNSAFE_RAW);
        if (!is_string($documentRoot) || $documentRoot === '') {
            // filter_input(INPUT_SERVER) is often null under PHP-FPM.
            $documentRoot = self::fromServerGlobal();
        }

        $resolved = $documentRoot !== '' ? realpath($documentRoot) : false;

        return is_string($resolved) ? $resolved : null;
    }

    /**
     * Not on the command line: WP-CLI sets DOCUMENT_ROOT itself, to the WordPress
     * directory, which is not the web root of a subdirectory install.
     *
     * @SuppressWarnings(PHPMD.Superglobals)
     */
    private static function fromServerGlobal(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }

        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';

        return is_string($documentRoot) ? (string) wp_unslash($documentRoot) : '';
    }
}
