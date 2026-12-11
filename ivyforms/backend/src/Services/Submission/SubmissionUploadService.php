<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Entity\Field\Field as FieldEntity;
use IvyForms\Infrastructure\WP\REST\SubmissionMultipartReader;
use IvyForms\Services\Entry\UploadedFileAccessFeature;
use IvyForms\Services\Entry\UploadedFileStoredValue;

/**
 * Merges multipart file parts into submission values (file keys like file-upload_0).
 */
class SubmissionUploadService
{
    /** @var list<string> URLs of the files the last merge saved, for a submission that is then refused. */
    private array $savedUrls = [];

    /**
     * The files {@see self::mergeUploadedFilesIntoValues()} last saved in this request.
     *
     * @return list<string>
     */
    public function getSavedUrls(): array
    {
        return $this->savedUrls;
    }

    /**
     * @param array<string, mixed> $params Request params with decoded `values` array
     * @param array<string, mixed> $uploadedFiles From {@see SubmissionMultipartReader::resolveUploadedFiles()}
     * @param array<\IvyForms\Entity\Field\Field> $formFields
     *
     * @return array<string, mixed>
     */
    public function mergeUploadedFilesIntoValues(
        array $params,
        array $uploadedFiles,
        array $formFields
    ): array {
        $mapRaw = isset($params['ivyforms_fm']) ? $params['ivyforms_fm'] : '';
        unset($params['ivyforms_fm']);

        $byLogicalKey = [];
        $this->savedUrls = [];
        if ($uploadedFiles !== [] && $this->hasMergeableValues($params) && is_string($mapRaw) && $mapRaw !== '') {
            $decodedMap = SubmissionMultipartReader::decodeFileParamMap($mapRaw);
            $this->ensureUploadHelpersLoaded();

            $this->assertUploadCountsBeforePersist($uploadedFiles, $decodedMap, $formFields);

            $byLogicalKey = SubmissionUploadFilePersister::collectUploadedUrls(
                $uploadedFiles,
                $decodedMap,
                $formFields
            );
            $this->savedUrls = array_merge([], ...array_values($byLogicalKey));
            $params = $this->applyUploadedUrls($params, $byLogicalKey);
        }

        return $this->withoutUnsavedFileValues($params, $byLogicalKey, $formFields);
    }

    /**
     * While file access permissions are on, a File Upload value is only what this request
     * saved. A value the browser sent on its own (a URL of somebody else's upload, or any
     * file under uploads) is dropped, so the download routes never serve a file the entry
     * did not upload.
     *
     * @param array<string, mixed> $params
     * @param array<string, string[]> $byLogicalKey URLs saved in this request
     * @param array<FieldEntity> $formFields
     * @return array<string, mixed>
     */
    private function withoutUnsavedFileValues(array $params, array $byLogicalKey, array $formFields): array
    {
        if (!UploadedFileAccessFeature::isEnabled() || !$this->hasMergeableValues($params)) {
            return $params;
        }

        foreach ($params['values'] as $logicalKey => $value) {
            if (
                isset($byLogicalKey[$logicalKey])
                || $value === ''
                || $value === null
                || $value === []
                || SubmissionUploadFileValidator::findFieldForUploadKey($formFields, (string) $logicalKey) === null
            ) {
                continue;
            }

            $params['values'][$logicalKey] = '';
        }

        return $params;
    }

    /**
     * Keeps File Upload values as they were before add-ons filtered the submission
     * (ivyforms/form/filter_submission_data). While file access permissions are on, a File
     * Upload value is only what this request saved, so a filter may empty it (a hidden field)
     * but not write one: a URL written there (a Set field value rule, custom code) would name
     * a file the entry did not upload, and the download routes would serve it.
     *
     * @param array<string, mixed> $saved Submission data before the filter
     * @param array<string, mixed> $filtered Submission data after the filter
     * @param array<FieldEntity> $formFields
     * @return array<string, mixed>
     */
    public function withSavedFileValuesOnly(array $saved, array $filtered, array $formFields): array
    {
        if (!UploadedFileAccessFeature::isEnabled()) {
            return $filtered;
        }

        foreach ($formFields as $field) {
            if (!$field instanceof FieldEntity || $field->getType() !== UploadedFileStoredValue::FIELD_TYPE) {
                continue;
            }

            // Submission data is keyed by field id; placeholders also read `type_index`.
            foreach ([(string) $field->getId(), $field->getType() . '_' . $field->getIndex()] as $key) {
                if (!array_key_exists($key, $filtered) || $this->isEmptyFileValue($filtered[$key])) {
                    continue;
                }

                if (!array_key_exists($key, $saved)) {
                    unset($filtered[$key]);
                    continue;
                }

                $filtered[$key] = $saved[$key];
            }
        }

        return $filtered;
    }

    /**
     * @param mixed $value
     */
    private function isEmptyFileValue($value): bool
    {
        return $value === '' || $value === null || $value === [];
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, string[]> $byLogicalKey
     *
     * @return array<string, mixed>
     */
    private function applyUploadedUrls(array $params, array $byLogicalKey): array
    {
        foreach ($byLogicalKey as $logicalKey => $urls) {
            if ($urls === []) {
                continue;
            }
            $params['values'][$logicalKey] = count($urls) === 1 ? $urls[0] : wp_json_encode($urls);
        }

        return $params;
    }

    /**
     * @param array<string, mixed> $uploadedFiles
     * @param array<string, string> $decodedMap
     * @param array<int, FieldEntity> $formFields
     */
    private function assertUploadCountsBeforePersist(
        array $uploadedFiles,
        array $decodedMap,
        array $formFields
    ): void {
        $countsByKey = SubmissionMultipartReader::groupUploadCountsByLogicalKey($uploadedFiles, $decodedMap);
        foreach ($countsByKey as $logicalKey => $count) {
            if ($count === 0) {
                continue;
            }
            $fieldEntity = SubmissionUploadFileValidator::findFieldForUploadKey($formFields, $logicalKey);
            // Checked for every key before any file is stored, so a rejected request leaves no files behind.
            SubmissionUploadFileValidator::assertUploadFieldExists($fieldEntity, $logicalKey);
            SubmissionUploadFileValidator::assertUploadCountWithinLimits($count, $fieldEntity, $logicalKey);
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    private function hasMergeableValues(array $params): bool
    {
        return array_key_exists('values', $params) && is_array($params['values']);
    }

    private function ensureUploadHelpersLoaded(): void
    {
        if (!function_exists('wp_handle_upload')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
    }
}
