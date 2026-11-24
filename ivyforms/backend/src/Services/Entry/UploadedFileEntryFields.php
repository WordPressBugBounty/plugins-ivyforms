<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Entity\Field\Field;
use IvyForms\Repository\EntryField\EntryFieldRepositoryInterface;
use IvyForms\Repository\Field\FieldRepositoryInterface;
use IvyForms\Services\Permissions\PermissionResourceResolver;
use IvyForms\Services\Translations\BackendStrings;

/**
 * The files an entry holds in one of its File Upload fields, for the download routes.
 *
 * Only a File Upload field (a repeater child too) of the form the entry belongs to holds
 * files. Any other field's value is what the visitor typed, so a file URL in it never
 * opens a stored file, and neither does a field of another form.
 */
class UploadedFileEntryFields
{
    private EntryFieldRepositoryInterface $entryFieldRepository;

    private FieldRepositoryInterface $fieldRepository;

    private PermissionResourceResolver $permissionResourceResolver;

    /** @var array<int, int|null> Entry id => form id, null for an entry that does not exist */
    private array $formIdByEntryId = [];

    public function __construct(
        EntryFieldRepositoryInterface $entryFieldRepository,
        FieldRepositoryInterface $fieldRepository,
        PermissionResourceResolver $permissionResourceResolver
    ) {
        $this->entryFieldRepository = $entryFieldRepository;
        $this->fieldRepository = $fieldRepository;
        $this->permissionResourceResolver = $permissionResourceResolver;
    }

    /**
     * @return list<array{name: string, url: string}>
     *
     * @throws NotFoundException When the field is not a File Upload field of the entry's form,
     *                           or the entry has no value for it.
     */
    public function storedFiles(int $entryId, int $fieldId): array
    {
        if (!$this->isFileUploadFieldOfEntryForm($entryId, $fieldId)) {
            throw new NotFoundException(BackendStrings::getExceptionStrings()['uploaded_file_not_found']);
        }

        $rows = $this->entryFieldRepository->findBy([
            'entryId' => (string) $entryId,
            'fieldId' => (string) $fieldId,
        ]);

        foreach ($rows as $row) {
            if ((int) $row->getEntryId() !== $entryId || (int) $row->getFieldId() !== $fieldId) {
                continue;
            }

            return UploadedFileStoredValue::extract($row->getFieldValue());
        }

        throw new NotFoundException(BackendStrings::getExceptionStrings()['uploaded_file_not_found']);
    }

    public function formIdOf(int $entryId): ?int
    {
        if ($entryId <= 0) {
            return null;
        }

        $this->primeFormIds([$entryId]);

        return $this->formIdByEntryId[$entryId];
    }

    /**
     * Looks up the forms of several entries with one query.
     *
     * @param list<int> $entryIds Positive ids
     */
    public function primeFormIds(array $entryIds): void
    {
        $missing = array_values(array_filter($entryIds, function (int $entryId): bool {
            return !array_key_exists($entryId, $this->formIdByEntryId);
        }));
        if ($missing === []) {
            return;
        }

        $formIds = $this->permissionResourceResolver->formIdsFromEntryIds($missing);
        foreach ($missing as $entryId) {
            $formId = (int) ($formIds[$entryId] ?? 0);
            $this->formIdByEntryId[$entryId] = $formId > 0 ? $formId : null;
        }
    }

    private function isFileUploadFieldOfEntryForm(int $entryId, int $fieldId): bool
    {
        $formId = $this->formIdOf($entryId);
        if ($formId === null || $fieldId <= 0) {
            return false;
        }

        $field = $this->fieldRepository->getFieldsByIds([$fieldId])[$fieldId] ?? null;

        return $field instanceof Field
            && $field->getType() === UploadedFileStoredValue::FIELD_TYPE
            && $field->getFormId() === $formId;
    }
}
