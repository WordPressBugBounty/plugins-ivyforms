<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry;

use IvyForms\Services\Payment\ProductSubmissionSnapshotHelper;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Stored entry data as the plain text of a personal data export, and the messages of an erase.
 */
final class EntryPersonalDataText
{
    /**
     * Field types (lowercase) whose answer is the text the person typed: exported as typed, even
     * when it reads as JSON. Other types may store a list or an object as JSON, Pro types too.
     */
    private const TYPED_FIELD_TYPES = [
        'text',
        'textarea',
        'paragraph',
        'rich_text',
        'email',
        'phone',
        'website',
        'hidden',
        'number',
        'date',
        'time',
        'streetaddress',
        'addressline2',
        'city',
        'state',
        'zip',
    ];

    /**
     * What an erase reports: the entries removed, the entries kept because they have a payment
     * record, then any other message.
     *
     * @return list<string>
     */
    public static function eraseMessages(int $removed, int $kept, string ...$more): array
    {
        $strings = BackendStrings::getEntriesStrings();
        $messages = [];
        if ($removed > 0) {
            $messages[] = sprintf($strings['personal_data_entries_removed'], $removed);
        }
        if ($kept > 0) {
            $messages[] = sprintf($strings['personal_data_entries_kept_paid'], $kept);
        }

        return array_values(array_merge($messages, $more));
    }

    /**
     * A stored answer as plain text: files as their links, a product as its summary, a list or
     * a JSON object as its items, a typed answer as typed.
     *
     * @param string $fieldType Lowercase
     * @param mixed $value
     */
    public static function fieldValue(string $fieldType, $value): string
    {
        if (is_string($value) && in_array($fieldType, self::TYPED_FIELD_TYPES, true)) {
            return self::strippedText($value);
        }

        if ($fieldType === UploadedFileStoredValue::FIELD_TYPE) {
            $files = array_map(
                static fn(array $file): string => $file['url'] !== '' ? $file['url'] : $file['name'],
                UploadedFileStoredValue::extract($value)
            );

            return implode(', ', $files);
        }

        if ($fieldType === 'product') {
            $value = (new ProductSubmissionSnapshotHelper())->toDisplaySummary($value);
        }

        return self::plainText($value);
    }

    /**
     * A submission date (site time, MySQL DATETIME) in the site's date and time format.
     */
    public static function date(string $dateCreated): string
    {
        if ($dateCreated === '') {
            return '';
        }

        $formatted = mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $dateCreated);

        return is_string($formatted) ? $formatted : $dateCreated;
    }

    /**
     * @param mixed $value
     */
    private static function plainText($value): string
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (!is_array($decoded)) {
                return self::strippedText($value);
            }
            $value = $decoded;
        }

        if (is_array($value)) {
            return self::listText($value);
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function strippedText(string $value): string
    {
        return trim(wp_strip_all_tags($value));
    }

    /**
     * Items joined with commas; a keyed item keeps its key, a choice its label.
     *
     * @param array<int|string, mixed> $items
     */
    private static function listText(array $items): string
    {
        $parts = [];
        foreach ($items as $key => $item) {
            $part = is_array($item) && isset($item['label']) && is_scalar($item['label'])
                ? trim((string) $item['label'])
                : self::plainText($item);
            if ($part !== '') {
                $parts[] = is_string($key) ? "{$key}: {$part}" : $part;
            }
        }

        return implode(', ', $parts);
    }
}
