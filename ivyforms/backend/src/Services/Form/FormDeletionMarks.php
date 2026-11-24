<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Form;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Helpers\TrashQueryHelper;

/**
 * The marks of forms whose permanent delete has started and not finished yet: one non-autoloaded
 * option per form ({@see TrashQueryHelper::DELETING_FORM_OPTION_PREFIX}).
 *
 * @package IvyForms\Services\Form
 */
class FormDeletionMarks
{
    public function mark(int $formId): void
    {
        // add_option() keeps an existing mark; not autoloaded, it is read only on Restore.
        add_option(TrashQueryHelper::DELETING_FORM_OPTION_PREFIX . $formId, 1, '', false);
    }

    public function clear(int $formId): void
    {
        delete_option(TrashQueryHelper::DELETING_FORM_OPTION_PREFIX . $formId);
    }

    /**
     * Reads the marks straight from the options table: get_option() remembers a missing option for
     * the rest of the request, so it would not see a mark another request wrote in the meantime.
     *
     * @param list<int> $formIds Already normalized
     * @return list<int> The given forms that are marked
     * @throws QueryExecutionException
     */
    public function filterMarked(array $formIds): array
    {
        global $wpdb;

        $prefix    = TrashQueryHelper::DELETING_FORM_OPTION_PREFIX;
        $markedIds = [];
        foreach (array_chunk($formIds, TrashQueryHelper::ID_CHUNK_SIZE) as $chunk) {
            $optionNames = array_map(static function (int $formId) use ($prefix): string {
                return $prefix . $formId;
            }, $chunk);

            $markedIds = array_merge($markedIds, TrashQueryHelper::fetchIds($wpdb, $wpdb->prepare(
                "SELECT SUBSTRING(option_name, %d) FROM {$wpdb->options} WHERE option_name IN ("
                    . implode(',', array_fill(0, count($optionNames), '%s')) . ')',
                strlen($prefix) + 1,
                ...$optionNames
            )));
        }

        return $markedIds;
    }
}
