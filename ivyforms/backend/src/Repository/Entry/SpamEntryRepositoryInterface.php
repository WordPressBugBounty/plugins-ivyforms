<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Repository\Entry;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

interface SpamEntryRepositoryInterface
{
    /**
     * Keep the body of an entry's Akismet check, to replay it in a later spam or ham report.
     *
     * @param array<string, string> $commentFields Check body, without the API key.
     */
    public function saveAkismetRequest(int $entryId, array $commentFields): void;

    /**
     * What a spam or ham report needs to know about each entry.
     *
     * @param int[] $entryIds
     * @return array<int, array{
     *     id: int,
     *     formId: int,
     *     status: string,
     *     ipAddress: string,
     *     userAgent: string,
     *     sourceURL: string,
     *     lifecycleStatus: string,
     *     akismetRequest: array<string, string>|null
     * }> Keyed by entry id; unknown ids are left out.
     */
    public function findReportRows(array $entryIds): array;

    /**
     * Stored values of an entry, keyed by field id.
     *
     * @return array<int, string>
     */
    public function findFieldValues(int $entryId): array;

    /**
     * Ids of spam entries outside Trash (their form too), oldest first.
     *
     * @param int|null $formId Only this form, or every form when null.
     * @param int[]|null $visibleFormIds Only these forms, or no restriction when null.
     * @return int[]
     */
    public function findSpamEntryIds(?int $formId, ?array $visibleFormIds, int $limit): array;
}
