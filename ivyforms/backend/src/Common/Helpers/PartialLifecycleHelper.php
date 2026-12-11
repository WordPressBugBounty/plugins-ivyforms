<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Common\Helpers;

use IvyForms\Entity\Entry\Entry;

/**
 * Lifecycle statuses of entries that are not submitted yet. Lite knows `draft`; an add-on
 * registers its own (status and label) and stores such entries itself.
 */
class PartialLifecycleHelper
{
    /** Statuses add-ons registered so far, kept so their entries stay labelled without the add-on. */
    public const REMEMBERED_OPTION = 'ivyforms_partial_lifecycle_statuses';

    private const MAX_STATUS_LENGTH = 20;
    private const RESERVED = [Entry::LIFECYCLE_SUBMITTED, Entry::LIFECYCLE_DRAFT, 'expiring_soon'];

    /**
     * Statuses add-ons register right now, as `status => label`. Only these can start a new
     * partial entry.
     *
     * @return array<string, string>
     */
    public static function addOnStatuses(): array
    {
        /**
         * Filters the lifecycle statuses add-ons use for entries that are not submitted yet.
         * Such entries are hidden from lists and counts unless their status is filtered for.
         *
         * @since 1.7.0
         *
         * @param array<string, string> $statuses Status (lowercase, up to 20 characters, not
         *                                        only digits) => label.
         */
        $statuses = self::usable(apply_filters('ivyforms/entry/partial_lifecycle_statuses', []));
        self::remember($statuses);

        return $statuses;
    }

    /**
     * Statuses Lite has a label for: the registered ones and those registered earlier. Rows
     * outlive the add-on that stored them, so their status keeps its label, filter and count.
     *
     * @return array<string, string>
     */
    public static function knownStatuses(): array
    {
        return self::addOnStatuses() + self::remembered();
    }

    /**
     * The status as stored. Only a missing one reads as `submitted` (rows older than the
     * lifecycle column); a status nobody registered is kept, never taken for a submission.
     *
     * @param mixed $stored
     */
    public static function fromStored($stored): string
    {
        $status = is_string($stored) ? sanitize_key($stored) : '';

        return $status === '' ? Entry::LIFECYCLE_SUBMITTED : $status;
    }

    /**
     * Every known status of a not-submitted entry: `draft`, the registered and the remembered ones.
     *
     * @return string[]
     */
    public static function all(): array
    {
        // A status may not be only digits, so no key is cast to an integer here.
        return array_merge([Entry::LIFECYCLE_DRAFT], array_keys(self::knownStatuses()));
    }

    /**
     * @param mixed $registered
     * @return array<string, string>
     */
    private static function usable($registered): array
    {
        if (!is_array($registered)) {
            return [];
        }

        $statuses = [];
        foreach ($registered as $status => $label) {
            $status = sanitize_key((string) $status);
            if (!self::isUsable($status)) {
                continue;
            }
            $statuses[$status] = is_string($label) && $label !== '' ? $label : $status;
        }

        return $statuses;
    }

    private static function isUsable(string $status): bool
    {
        // PHP turns an all-digit array key into an integer, which no stored status would equal.
        return $status !== ''
            && strlen($status) <= self::MAX_STATUS_LENGTH
            && !ctype_digit($status)
            && !in_array($status, self::RESERVED, true);
    }

    /**
     * @return array<string, string>
     */
    private static function remembered(): array
    {
        return self::usable(get_option(self::REMEMBERED_OPTION, []));
    }

    /**
     * Written only when a status is new, and a remembered label is kept, so the label does not
     * flip between request languages.
     *
     * @param array<string, string> $statuses
     */
    private static function remember(array $statuses): void
    {
        $remembered = self::remembered();
        if (array_diff_key($statuses, $remembered) === []) {
            return;
        }

        update_option(self::REMEMBERED_OPTION, $remembered + $statuses);
    }
}
