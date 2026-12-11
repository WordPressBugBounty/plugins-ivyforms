<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

/**
 * Files that this request saved to private entry storage, with the field each one
 * belongs to.
 *
 * Only these URLs are trusted as file-upload values of the submission and only these
 * get signed recipient links in its notification emails. A file URL typed or posted
 * by the visitor is never in here.
 */
final class UploadedFileRegistry
{
    /** @var array<string, int> Stored file URL => field id */
    private static array $stored = [];

    public static function record(string $url, int $fieldId): void
    {
        if ($url !== '' && $fieldId > 0) {
            self::$stored[$url] = $fieldId;
        }
    }

    public static function fieldIdFor(string $url): ?int
    {
        return self::$stored[$url] ?? null;
    }

    /**
     * @return array<string, int> Stored file URL => field id
     */
    public static function all(): array
    {
        return self::$stored;
    }

    /**
     * Forget every recorded URL, so a request that sends for several entries in turn signs
     * only the files of the entry being sent.
     */
    public static function clear(): void
    {
        self::$stored = [];
    }
}
