<?php

/**
 * Uploaded files hook for deletion
 */

namespace IvyForms\Services\InstallActions;

use IvyForms\Services\Submission\UploadedFileDirectoryGuard;
use IvyForms\Services\Submission\UploadedFileLegacyImporter;
use IvyForms\Services\Submission\UploadedFileMoveRun;
use IvyForms\Services\Submission\UploadedFilePublicRestore;
use IvyForms\Services\Submission\UploadedFileStorageKey;

/**
 * Class DeleteUploadedFilesHook
 *
 * @package IvyForms\Services\InstallActions
 */
class DeleteUploadedFilesHook
{
    /**
     * Delete this site's private uploads folder and the options, transients and
     * scheduled event that track it.
     */
    public static function delete(): void
    {
        // The entries are gone, so nothing refers to this site's private uploads any more.
        // The key stays when the folder could not be deleted: it is what finds it again.
        if (UploadedFileDirectoryGuard::deleteSiteFolder()) {
            delete_option(UploadedFileStorageKey::OPTION);
        }
        delete_option(UploadedFileMoveRun::LOCK_NAME . '.lock');
        delete_transient(UploadedFileLegacyImporter::RETRY_TRANSIENT);
        delete_transient(UploadedFilePublicRestore::RETRY_TRANSIENT);
        wp_clear_scheduled_hook(UploadedFileMoveRun::CONTINUE_HOOK);
        delete_transient(UploadedFileStorageKey::OWNER_WARNING_TRANSIENT);
    }
}
