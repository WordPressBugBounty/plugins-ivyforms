<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

/**
 * Writes IvyForms' own small files into the private upload folders (deny-all files, the
 * owner file) once.
 */
final class UploadedFilePrivateFileWriter
{
    /**
     * Writes $contents to $path unless the file already exists. A failure is logged, not
     * thrown: uploads keep working, and the log tells an operator what to fix by hand.
     */
    public static function writeIfMissing(string $path, string $contents): void
    {
        if (is_file($path) || !is_dir(dirname($path))) {
            return;
        }

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            error_log(sprintf('IvyForms: could not write %s in the private uploads folder.', $path));
        }
    }
}
