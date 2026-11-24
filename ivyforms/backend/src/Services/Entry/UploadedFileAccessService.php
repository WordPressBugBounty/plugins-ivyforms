<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Routes\Routes;
use IvyForms\Services\Permissions\PermissionGate;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Entry\UploadedFile;

/**
 * Serves File Upload values through a capability-checked download URL.
 *
 * Admin payloads never include the public uploads URL. The file is read from
 * disk only after view_download_uploaded_files is granted for the entry's form, and
 * only from a File Upload field of that form (UploadedFileEntryFields).
 */
class UploadedFileAccessService
{
    private UploadedFileEntryFields $entryFields;

    private PermissionGate $permissionGate;

    /** @var array<int, array<int, bool>> User id => entry id => may download */
    private array $canDownloadByEntryId = [];

    public function __construct(UploadedFileEntryFields $entryFields, PermissionGate $permissionGate)
    {
        $this->entryFields = $entryFields;
        $this->permissionGate = $permissionGate;
    }

    /**
     * Replace stored upload URLs with download links, or filenames when access is denied.
     *
     * @param mixed $storedValue
     */
    public function presentForAdmin(int $entryId, int $fieldId, $storedValue): string
    {
        $canDownload = $entryId > 0 && $fieldId > 0 && $this->canDownloadEntry($entryId);

        $presented = UploadedFileStoredValue::present(
            $storedValue,
            function (array $file, int $index) use ($canDownload, $entryId, $fieldId): array {
                $item = ['name' => $file['name']];
                if ($canDownload && $file['url'] !== '') {
                    // Entry uploads go through the download route; a Media Library copy is public already.
                    $item['url'] = UploadedFilePath::entryRelativePath($file['url']) !== null
                        ? $this->downloadUrl($entryId, $fieldId, $index)
                        : $file['url'];
                }

                return $item;
            }
        );

        return $presented ?? UploadedFileStoredValue::plainValue($storedValue);
    }

    /**
     * @param list<int> $entryIds
     */
    public function primeEntryAccess(array $entryIds): void
    {
        $userId = get_current_user_id();
        $missing = [];
        foreach ($entryIds as $entryId) {
            $entryId = (int) $entryId;
            if ($entryId <= 0 || isset($this->canDownloadByEntryId[$userId][$entryId])) {
                continue;
            }
            $missing[] = $entryId;
        }

        if ($missing === []) {
            return;
        }

        $this->entryFields->primeFormIds($missing);
        foreach ($missing as $entryId) {
            $formId = $this->entryFields->formIdOf($entryId);
            $this->canDownloadByEntryId[$userId][$entryId] = $formId !== null
                && $this->permissionGate->canDownloadUploadedFiles($formId);
        }
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function resolve(int $entryId, int $fieldId, int $index): UploadedFile
    {
        if (!$this->canDownloadEntry($entryId)) {
            throw new ForbiddenException(BackendStrings::getExceptionStrings()['forbidden']);
        }

        $files = $this->entryFields->storedFiles($entryId, $fieldId);
        if (!isset($files[$index])) {
            throw new NotFoundException(BackendStrings::getExceptionStrings()['uploaded_file_not_found']);
        }

        $path = UploadedFilePath::fromUploadUrl($files[$index]['url']);
        if ($path === null) {
            throw new NotFoundException(BackendStrings::getExceptionStrings()['uploaded_file_not_found']);
        }

        return $this->uploadedFile($path, $files[$index]['name'], $entryId, $fieldId, $index);
    }

    /**
     * The file a recipient link token (see UploadedFileRecipientToken) was signed for.
     * Null when the token is malformed, expired or not signed on this site, and when the
     * entry named in it no longer holds that file in that field (entry deleted, moved to
     * another form, file replaced).
     */
    public function describeRecipientFile(string $token): ?UploadedFile
    {
        $link = UploadedFileRecipientToken::claims($token);
        $signed = $link !== null ? $this->signedRecipientFile($token, $link) : null;
        $path = $signed !== null ? UploadedFilePath::fromEntryRelativePath($signed['relative']) : null;
        if ($link === null || $signed === null || $path === null) {
            return null;
        }

        return $this->uploadedFile(
            $path,
            $signed['name'] ?? basename($path),
            $link['entryId'],
            $link['fieldId'],
            $signed['index']
        );
    }

    /**
     * The file the token is signed for: the one named in a link without an entry, or the
     * matching one of the entry field's files.
     *
     * @param array{formId: int, entryId: int, fieldId: int, relative: string|null} $link
     * @return array{relative: string, index: int, name?: string}|null The name as the entry stores it
     */
    private function signedRecipientFile(string $token, array $link): ?array
    {
        if ($link['entryId'] <= 0) {
            $relative = (string) $link['relative'];

            return UploadedFileRecipientToken::isIssuedFor($token, $relative)
                ? ['relative' => $relative, 'index' => 0]
                : null;
        }

        if ($this->entryFields->formIdOf($link['entryId']) !== $link['formId']) {
            return null;
        }

        try {
            $files = $this->entryFields->storedFiles($link['entryId'], $link['fieldId']);
        } catch (NotFoundException $exception) {
            return null;
        }

        foreach ($files as $index => $file) {
            $relative = UploadedFilePath::entryRelativePath($file['url']);
            if ($relative !== null && UploadedFileRecipientToken::isIssuedFor($token, $relative)) {
                return ['relative' => $relative, 'index' => (int) $index, 'name' => $file['name']];
            }
        }

        return null;
    }

    private function uploadedFile(string $path, string $name, int $entryId, int $fieldId, int $index): UploadedFile
    {
        return new UploadedFile(
            $path,
            UploadedFileStoredValue::fileName($name),
            $this->mimeType($path),
            $this->fileSize($path),
            $entryId,
            $fieldId,
            $index
        );
    }

    private function canDownloadEntry(int $entryId): bool
    {
        $this->primeEntryAccess([$entryId]);

        return $this->canDownloadByEntryId[get_current_user_id()][$entryId] ?? false;
    }

    private function downloadUrl(int $entryId, int $fieldId, int $index): string
    {
        return add_query_arg(
            [
                'fieldId'  => $fieldId,
                'index'    => $index,
                '_wpnonce' => wp_create_nonce('wp_rest'),
            ],
            rest_url(Routes::$routeNamespace . '/entry/' . $entryId . '/file')
        );
    }

    private function fileSize(string $path): ?int
    {
        $size = filesize($path);
        if ($size === false) {
            return null;
        }

        return $size;
    }

    private function mimeType(string $path): string
    {
        $checked = wp_check_filetype(basename($path));
        if (!empty($checked['type'])) {
            return (string) $checked['type'];
        }

        return 'application/octet-stream';
    }
}
