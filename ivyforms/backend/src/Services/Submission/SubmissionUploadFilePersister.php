<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Common\Exceptions\FieldValidationException;
use IvyForms\Entity\Field\Field as FieldEntity;
use IvyForms\Infrastructure\WP\REST\SubmissionMultipartReader;
use IvyForms\Services\Entry\UploadedFileAccessFeature;
use IvyForms\Services\Entry\UploadedFileRegistry;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Validates and persists a single multipart file upload for form submission.
 */
final class SubmissionUploadFilePersister
{
    /**
     * @param array<string, mixed> $filesLookup
     * @param array<string, string> $decodedMap
     * @param array<int, FieldEntity> $formFields
     *
     * @return array<string, string[]>
     */
    public static function collectUploadedUrls(
        array $filesLookup,
        array $decodedMap,
        array $formFields
    ): array {
        /** @var array<string, string[]> $byLogicalKey */
        $byLogicalKey = [];

        foreach ($filesLookup as $paramName => $fileStruct) {
            $logicalKey = SubmissionMultipartReader::resolveLogicalUploadKey(
                (string) $paramName,
                $decodedMap
            );
            if ($logicalKey === null || !is_array($fileStruct)) {
                continue;
            }

            $url = self::processUploadedFile($fileStruct, $logicalKey, $formFields);
            if ($url === null) {
                continue;
            }

            if (!isset($byLogicalKey[$logicalKey])) {
                $byLogicalKey[$logicalKey] = [];
            }
            $byLogicalKey[$logicalKey][] = $url;
        }

        return $byLogicalKey;
    }

    /**
     * @param array<string, mixed> $fileStruct
     * @param array<int, FieldEntity> $formFields
     */
    public static function processUploadedFile(
        array $fileStruct,
        string $logicalKey,
        array $formFields
    ): ?string {
        if (($fileStruct['error'] ?? \UPLOAD_ERR_NO_FILE) === \UPLOAD_ERR_NO_FILE) {
            return null;
        }

        SubmissionUploadFileValidator::assertUploadSucceeded($fileStruct, $logicalKey);
        SubmissionUploadFileValidator::assertValidTmpFile($fileStruct, $logicalKey);

        $size = isset($fileStruct['size']) ? (int) $fileStruct['size'] : 0;
        $fieldEntity = SubmissionUploadFileValidator::findFieldForUploadKey($formFields, $logicalKey);
        SubmissionUploadFileValidator::assertUploadFieldExists($fieldEntity, $logicalKey);
        SubmissionUploadFileValidator::assertFileSizeWithinLimits($size, $fieldEntity, $logicalKey);
        $fileStruct = SubmissionUploadFiletypeFilter::applySniffedFilename($fileStruct);
        SubmissionUploadFileValidator::assertAllowedExtension($fileStruct, $fieldEntity, $logicalKey);

        if (
            UploadedFileAccessFeature::isEnabled()
            && self::shouldUseIvyformsEntryDirectory($fieldEntity)
            && !UploadedFileDirectoryGuard::acceptsUploads()
        ) {
            // Visitors get the generic upload error; the admin notice explains the setup.
            error_log('IvyForms: ' . BackendStrings::getExceptionStrings()['entry_uploads_unavailable']);
            self::throwUploadFieldError($logicalKey, 'file_upload_failed');
        }

        $result = self::storeUploadedFile($fileStruct, $fieldEntity);
        if (isset($result['error'])) {
            self::throwUploadFieldError($logicalKey, 'file_upload_failed');
        }

        $url = self::resolvePublicFileUrl($result, $fieldEntity, $logicalKey);
        self::recordPrivateUpload($url, $fieldEntity);

        return $url;
    }

    /**
     * Remember a file saved to private entry storage, so this request's notifications can
     * sign a link for it (and nothing else).
     */
    private static function recordPrivateUpload(string $url, ?FieldEntity $fieldEntity): void
    {
        if (
            $fieldEntity instanceof FieldEntity
            && UploadedFileAccessFeature::isEnabled()
            && self::shouldUseIvyformsEntryDirectory($fieldEntity)
        ) {
            UploadedFileRegistry::record($url, (int) $fieldEntity->getId());
        }
    }

    /**
     * @param array<string, mixed> $fileStruct
     *
     * @return array<string, mixed>
     */
    private static function storeUploadedFile(array $fileStruct, ?FieldEntity $fieldEntity): array
    {
        $useIvyformsEntryDir = self::shouldUseIvyformsEntryDirectory($fieldEntity);

        SubmissionUploadFiletypeFilter::beginContext($fileStruct, $fieldEntity);
        add_filter(
            SubmissionUploadFiletypeFilter::FILETYPE_FILTER,
            [SubmissionUploadFiletypeFilter::class, 'filterFiletypeAndExt'],
            10,
            5
        );

        if ($useIvyformsEntryDir) {
            SubmissionUploadDirectoryFilter::beginIvyformsEntryContext();
        }

        try {
            $overrides = apply_filters(
                'ivyforms/file-upload/wp_handle_upload_overrides',
                ['test_form' => false],
                $fileStruct,
                $fieldEntity
            );
            if (!is_array($overrides)) {
                $overrides = ['test_form' => false];
            }
            if ($useIvyformsEntryDir && UploadedFileAccessFeature::isEnabled()) {
                $overrides['unique_filename_callback'] = [
                    SubmissionUploadDirectoryFilter::class,
                    'uniqueEntryFilename',
                ];
            }

            $tmp = isset($fileStruct['tmp_name']) ? (string) $fileStruct['tmp_name'] : '';
            $useSideload = $tmp !== '' && !is_uploaded_file($tmp);

            return $useSideload
                ? wp_handle_sideload($fileStruct, $overrides)
                : wp_handle_upload($fileStruct, $overrides);
        } finally {
            if ($useIvyformsEntryDir) {
                SubmissionUploadDirectoryFilter::endContext();
            }
            remove_filter(
                SubmissionUploadFiletypeFilter::FILETYPE_FILTER,
                [SubmissionUploadFiletypeFilter::class, 'filterFiletypeAndExt'],
                10
            );
            SubmissionUploadFiletypeFilter::endContext();
        }
    }

    /**
     * @param array<string, mixed> $result
     */
    private static function resolvePublicFileUrl(
        array $result,
        ?FieldEntity $fieldEntity,
        string $logicalKey
    ): string {
        $url = isset($result['url']) ? (string) $result['url'] : '';
        if ($url === '') {
            self::throwUploadFieldError($logicalKey, 'file_upload_failed');
        }

        if (
            !$fieldEntity instanceof FieldEntity
            || $fieldEntity->getFieldAdvancedSettings()->getSaveUploadsTo() !== 'media_library'
            || empty($result['file'])
        ) {
            return $url;
        }

        return self::urlForRegisteredAttachment($result, $fieldEntity, $logicalKey, $url);
    }

    /**
     * Register a Media Library attachment and return the URL stored on the entry.
     *
     * @param array<string, mixed> $result
     */
    private static function urlForRegisteredAttachment(
        array $result,
        ?FieldEntity $fieldEntity,
        string $logicalKey,
        string $url
    ): string {
        $attachmentId = SubmissionUploadMediaRegistrar::registerAttachment((string) $result['file']);
        if ($attachmentId <= 0) {
            return $url;
        }

        $attachmentUrl = wp_get_attachment_url($attachmentId);
        $mediaUrl = is_string($attachmentUrl) && $attachmentUrl !== '' ? $attachmentUrl : '';

        /**
         * Fires after a submission upload is registered as a Media Library attachment.
         *
         * @since 1.6.0
         *
         * Arguments:
         * - int $attachmentId Media Library attachment ID
         * - string $attachmentUrl Public URL of the attachment
         * - string $logicalKey Submission field key for the upload
         * - FieldEntity|null $field Field the upload belongs to
         *
         * Example usage:
         * add_action('ivyforms/submission/upload_attachment_created', function (
         *     $attachmentId,
         *     $attachmentUrl,
         *     $logicalKey,
         *     $field
         * ) {
         *     // …
         * }, 10, 4);
         */
        do_action(
            'ivyforms/submission/upload_attachment_created',
            $attachmentId,
            $mediaUrl,
            $logicalKey,
            $fieldEntity
        );

        return $mediaUrl !== '' ? $mediaUrl : $url;
    }

    private static function shouldUseIvyformsEntryDirectory(?FieldEntity $fieldEntity): bool
    {
        if (!$fieldEntity instanceof FieldEntity) {
            return false;
        }

        return $fieldEntity->getFieldAdvancedSettings()->getSaveUploadsTo() === 'ivyforms';
    }

    /**
     * @throws FieldValidationException
     */
    private static function throwUploadFieldError(string $logicalKey, string $code): void
    {
        $strings = BackendStrings::getExceptionStrings();
        $message = $strings[$code] ?? $strings['file_upload_failed'];

        throw new FieldValidationException($message, [
            $logicalKey => ['code' => $code],
        ]);
    }
}
