<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

use IvyForms\Services\Submission\SubmissionUploadDirectoryFilter;

/**
 * The token of a recipient download link ({@see UploadedFileRecipientLink}).
 *
 * It is `form.entry.field.expiry.signature`. The signature also covers the site and the
 * file, so the download route serves only the file of that entry field the token was
 * signed for, and nothing once the entry no longer holds it. Without a saved entry
 * (`entry` 0) the token also names the file: `form.0.field.expiry.name.signature`.
 *
 * The token is short on purpose: CRM and newsletter fields hold about 255 characters
 * (MailChimp cuts a longer value, Salesforce rejects the whole record).
 */
final class UploadedFileRecipientToken
{
    private const TTL = 2592000;

    /** 128 bits of the HMAC-SHA256. */
    private const SIGNATURE_BYTES = 16;

    /**
     * A token for the entry upload at $relative (`ivyforms/entry/<name>`), valid for 30 days.
     */
    public static function issue(string $relative, int $formId, int $entryId, int $fieldId): string
    {
        $parts = [$formId, max(0, $entryId), $fieldId, time() + self::TTL];
        if ($entryId <= 0) {
            // No saved entry to find the file in, so the token names it.
            $parts[] = self::base64UrlEncode(substr($relative, strlen(self::entryDirectoryPrefix())));
        }

        $claims = implode('.', $parts);

        return $claims . '.' . self::signature($claims, $relative);
    }

    /**
     * What a well-formed, unexpired token names, before its signature is checked; null
     * for any other token. `relative` is the file of a token without a saved entry. For an
     * entry token it is null: the file is the one of that entry field's files the token
     * was signed for ({@see isIssuedFor()}).
     *
     * @return array{formId: int, entryId: int, fieldId: int, relative: string|null}|null
     */
    public static function claims(string $token): ?array
    {
        $parts = self::parts($token);
        if ($parts === null || (int) $parts[2] <= 0 || (int) $parts[3] < time()) {
            return null;
        }

        $relative = count($parts) === 6 ? self::relativeFromName($parts[4]) : null;

        return count($parts) === 5 || $relative !== null
            ? [
                'formId'   => (int) $parts[0],
                'entryId'  => (int) $parts[1],
                'fieldId'  => (int) $parts[2],
                'relative' => $relative,
            ]
            : null;
    }

    /**
     * Whether $token was signed on this site for the entry upload at $relative.
     */
    public static function isIssuedFor(string $token, string $relative): bool
    {
        $dot = strrpos($token, '.');
        if ($dot === false) {
            return false;
        }

        $signature = substr($token, $dot + 1);

        return $signature !== '' && hash_equals(self::signature(substr($token, 0, $dot), $relative), $signature);
    }

    /**
     * Form, entry, field and expiry numbers, then the file name only when entry is 0 (an
     * entry token never names its file), then the signature.
     *
     * @return list<string>|null
     */
    private static function parts(string $token): ?array
    {
        $parts = explode('.', $token);
        $numbers = preg_grep('/^\d{1,12}$/', array_slice($parts, 0, 4));
        $expectedCount = (int) ($parts[1] ?? 0) > 0 ? 5 : 6;

        return count($parts) === $expectedCount && is_array($numbers) && count($numbers) === 4 ? $parts : null;
    }

    private static function signature(string $claims, string $relative): string
    {
        $hmac = hash_hmac('sha256', self::blogId() . '|' . $claims . '|' . $relative, self::key(), true);

        return self::base64UrlEncode(substr($hmac, 0, self::SIGNATURE_BYTES));
    }

    private static function relativeFromName(string $encodedName): ?string
    {
        $name = self::base64UrlDecode($encodedName);
        $relative = $name !== null && $name !== '' ? self::entryDirectoryPrefix() . $name : null;

        return $relative !== null && UploadedFilePath::isEntryRelativePath($relative) ? $relative : null;
    }

    private static function entryDirectoryPrefix(): string
    {
        return SubmissionUploadDirectoryFilter::ENTRY_DIRECTORY . '/';
    }

    private static function blogId(): int
    {
        return function_exists('get_current_blog_id') ? (int) get_current_blog_id() : 1;
    }

    private static function key(): string
    {
        return wp_salt('ivyforms_uploaded_file');
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): ?string
    {
        $value = strtr($value, '-_', '+/');
        $pad = strlen($value) % 4;
        if ($pad > 0) {
            $value .= str_repeat('=', 4 - $pad);
        }

        $decoded = base64_decode($value, true);

        return is_string($decoded) ? $decoded : null;
    }
}
