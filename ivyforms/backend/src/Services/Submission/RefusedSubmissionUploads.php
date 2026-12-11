<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

/**
 * Removes the files a request saved for a submission that was then refused before any entry was
 * stored (Akismet rejected it as spam, IVY-1638), so nothing will ever point at them.
 *
 * Only what the request itself saved goes, and only files IvyForms owns, by the rules of
 * {@see SubmissionUploadCleaner}; a file a stored entry points at stays.
 */
final class RefusedSubmissionUploads
{
    /**
     * @param list<string> $urls {@see SubmissionUploadService::getSavedUrls()}
     */
    public static function delete(array $urls): void
    {
        if ($urls === []) {
            return;
        }

        $uploads = wp_upload_dir(null, false);
        if (!empty($uploads['error'])) {
            return;
        }

        $files = SubmissionUploadCleaner::ownedFiles(array_fill_keys($urls, true), $uploads);
        if ($files === []) {
            return;
        }

        $fileNames = array_values(array_unique(array_map('basename', array_keys($files))));
        // No entry is being deleted, so no entry is left out of the lookup.
        $referenced = SubmissionUploadCleaner::referencedElsewhere($fileNames, [0]);

        foreach ($files as $file => $attachmentId) {
            if (isset($referenced[basename($file)])) {
                continue;
            }

            if ($attachmentId > 0) {
                wp_delete_attachment($attachmentId, true);
                continue;
            }

            wp_delete_file($file);
        }
    }
}
