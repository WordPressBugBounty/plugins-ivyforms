<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

use IvyForms\Routes\Routes;

/**
 * How a saved entry upload leaves the site: recipients (notification emails, Slack,
 * Google Sheets and other integrations) get a signed download link, and the visitor's
 * confirmation shows the file name.
 *
 * In the submission request only files this request saved ({@see UploadedFileRegistry})
 * are signed, so a URL a visitor typed into a field never turns into a working link.
 * Integrations that run later (cron, Zapier) sign the File Upload values saved on the
 * entry ({@see signEntryFieldRows()}). The link carries an {@see UploadedFileRecipientToken};
 * the download route serves only the file of that entry field the token was signed for.
 */
final class UploadedFileRecipientLink
{
    public const ROUTE = '/entry/file/recipient';

    /**
     * Replace this request's stored file URLs in rendered email content with signed links.
     */
    public static function signStoredFiles(string $content, int $formId, int $entryId): string
    {
        return UploadedFileUrls::replace($content, self::signerForThisRequest($formId, $entryId));
    }

    /**
     * Replace this request's stored file URLs in submission or placeholder values with
     * signed links, for integrations that run in the submission request. Sign after smart
     * logic has read the values, so a rule on the file name still matches.
     *
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public static function signStoredFilesInList(array $values, int $formId, int $entryId): array
    {
        return UploadedFileUrls::replace($values, self::signerForThisRequest($formId, $entryId));
    }

    /**
     * Replace this request's stored file URLs with their file names, for text the visitor
     * sees (the confirmation message and redirect URL).
     *
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public static function nameStoredFilesInList(array $values): array
    {
        if (!UploadedFileAccessFeature::isEnabled() || UploadedFileRegistry::all() === []) {
            return $values;
        }

        return UploadedFileUrls::replace($values, static function (string $url): ?string {
            if (UploadedFileRegistry::fieldIdFor($url) === null || UploadedFilePath::entryRelativePath($url) === null) {
                return null;
            }

            return UploadedFileStoredValue::extract($url)[0]['name'] ?? null;
        });
    }

    /**
     * Sign the File Upload values saved on an entry, for integrations that run after the
     * submission request (cron, Zapier sample), when this request's registry is empty.
     * Other fields keep their values, so a URL typed into a text field is never signed.
     * The rows may be formatted for display (repeater groups joined); every file URL in
     * them is found, and the download route checks that it belongs to that entry field.
     *
     * @param array<int, array<string, mixed>> $entryFieldRows Rows of this entry, with fieldId and fieldValue
     * @param array<int|string, object>        $formFields     The form's fields, children included
     * @return array<int, array<string, mixed>>
     */
    public static function signEntryFieldRows(
        array $entryFieldRows,
        array $formFields,
        int $formId,
        int $entryId
    ): array {
        if ($entryId <= 0 || !UploadedFileAccessFeature::isEnabled()) {
            return $entryFieldRows;
        }

        $fileUploadFieldIds = self::fileUploadFieldIds($formFields);
        foreach ($entryFieldRows as $key => $row) {
            $fieldId = (int) ($row['fieldId'] ?? 0);
            if (!isset($fileUploadFieldIds[$fieldId], $row['fieldValue'])) {
                continue;
            }

            $entryFieldRows[$key]['fieldValue'] = UploadedFileUrls::replace(
                $row['fieldValue'],
                static function (string $url) use ($formId, $entryId, $fieldId): ?string {
                    $relative = UploadedFilePath::entryRelativePath($url);

                    return $relative !== null ? self::sign($relative, $formId, $entryId, $fieldId) : null;
                }
            );
        }

        return $entryFieldRows;
    }

    /**
     * Treat the File Upload values saved on an entry as stored by this request, so notifications
     * sent for the entry later (Pro "Resend notification") sign them as on submission. Other
     * fields are left out, so a URL typed into a text field is never signed.
     *
     * Replaces what was recorded before: a bulk resend calls this per entry, and one entry must
     * not sign another entry's file URL.
     *
     * @param array<int, mixed>         $storedValues Stored value per field id
     * @param array<int|string, object> $formFields   The form's fields, children included
     */
    public static function recordEntryFiles(array $storedValues, array $formFields): void
    {
        UploadedFileRegistry::clear();

        if (!UploadedFileAccessFeature::isEnabled()) {
            return;
        }

        foreach (array_keys(self::fileUploadFieldIds($formFields)) as $fieldId) {
            if (!isset($storedValues[$fieldId])) {
                continue;
            }

            UploadedFileUrls::replace($storedValues[$fieldId], static function (string $url) use ($fieldId): ?string {
                if (UploadedFilePath::entryRelativePath($url) !== null) {
                    UploadedFileRegistry::record($url, $fieldId);
                }

                return null;
            });
        }
    }

    /**
     * Signs a URL this request stored (null for any other URL), or null when there is none.
     *
     * @return (callable(string): ?string)|null
     */
    private static function signerForThisRequest(int $formId, int $entryId): ?callable
    {
        if (!UploadedFileAccessFeature::isEnabled() || UploadedFileRegistry::all() === []) {
            return null;
        }

        return static function (string $url) use ($formId, $entryId): ?string {
            $fieldId = UploadedFileRegistry::fieldIdFor($url);
            $relative = $fieldId !== null ? UploadedFilePath::entryRelativePath($url) : null;

            return $fieldId !== null && $relative !== null
                ? self::sign($relative, $formId, $entryId, $fieldId)
                : null;
        };
    }

    /**
     * @param array<int|string, object> $formFields
     * @return array<int, true>
     */
    private static function fileUploadFieldIds(array $formFields): array
    {
        $ids = [];
        foreach ($formFields as $field) {
            if (
                is_object($field)
                && method_exists($field, 'getType')
                && method_exists($field, 'getId')
                && $field->getType() === UploadedFileStoredValue::FIELD_TYPE
            ) {
                $ids[(int) $field->getId()] = true;
            }
        }

        return $ids;
    }

    private static function sign(string $relative, int $formId, int $entryId, int $fieldId): string
    {
        return add_query_arg(
            'token',
            UploadedFileRecipientToken::issue($relative, $formId, $entryId, $fieldId),
            rest_url(Routes::$routeNamespace . self::ROUTE)
        );
    }
}
