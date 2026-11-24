<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Services\Entry\UploadedFileAccessFeature;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Admin notices about the private upload folder, for administrators.
 */
final class UploadedFileAdminNotices
{
    /**
     * Admin notice while file access permissions are on but uploads cannot be stored, so
     * every upload to the IvyForms default location is rejected. It shows on the site's
     * admin screens, IvyForms screens included (AdminHooks keeps it there). There is no
     * public fallback: a public folder would hand out the files the permissions protect.
     */
    public static function renderUnavailableNotice(): void
    {
        if (
            !UploadedFileAccessFeature::isEnabled()
            || !current_user_can('manage_options')
            || UploadedFileDirectoryGuard::acceptsUploads()
        ) {
            return;
        }

        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html(BackendStrings::getExceptionStrings()['entry_uploads_unavailable'])
        );
    }

    /**
     * Admin notice while this site's private folder belongs to another site: a copy of a
     * site (staging) keeps the option and writes into the original's folder. Same screens
     * as renderUnavailableNotice(); admin and cron requests also log it
     * (UploadedFileStorageKey::warnIfOwnedElsewhere()).
     */
    public static function renderOwnedElsewhereNotice(): void
    {
        if (!UploadedFileAccessFeature::isEnabled() || !current_user_can('manage_options')) {
            return;
        }

        $siteDirectory = UploadedFileDirectoryGuard::siteDirectory();
        if ($siteDirectory === null || !UploadedFileStorageKey::isOwnedElsewhere($siteDirectory)) {
            return;
        }

        printf(
            '<div class="notice notice-warning"><p>%s</p></div>',
            esc_html(sprintf(
                BackendStrings::getExceptionStrings()['entry_uploads_folder_owned_elsewhere'],
                UploadedFileStorageKey::OPTION,
                UploadedFileStorageKey::OWNER_FILE_NAME,
                (string) UploadedFileDirectoryGuard::siteDirectory()
            ))
        );
    }
}
