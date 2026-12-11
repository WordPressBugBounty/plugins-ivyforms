<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Repository\Media;

use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Reads the WordPress posts and postmeta tables.
 *
 * IvyForms registers its attachments without a parent, so a parent means a post claimed the
 * attachment (WordPress moves attachments up to the grandparent when their post is deleted).
 * `_thumbnail_id` covers a featured image on a post the attachment is not attached to.
 */
class PostAttachmentUsageRepository implements PostAttachmentUsageRepositoryInterface
{
    /** @var \wpdb */
    private $wpdb;

    public function __construct()
    {
        global $wpdb;
        $this->wpdb = $wpdb;
    }

    /**
     * @param list<int> $attachmentIds
     * @return list<int>
     * @throws QueryExecutionException
     */
    public function findUsedByPosts(array $attachmentIds): array
    {
        if ($attachmentIds === []) {
            return [];
        }

        $ids        = implode(',', array_fill(0, count($attachmentIds), '%d'));
        $metaValues = implode(',', array_fill(0, count($attachmentIds), '%s'));
        $found      = $this->wpdb->get_col($this->wpdb->prepare(
            "SELECT ID FROM {$this->wpdb->posts} WHERE ID IN ({$ids}) AND post_parent > 0
             UNION
             SELECT meta_value FROM {$this->wpdb->postmeta}
             WHERE meta_key = '_thumbnail_id' AND meta_value IN ({$metaValues})",
            ...array_merge($attachmentIds, array_map('strval', $attachmentIds))
        ));

        if ($this->wpdb->last_error !== '') {
            throw new QueryExecutionException(
                BackendStrings::getExceptionStrings()['unable_find_by_id'] . __CLASS__
            );
        }

        return array_values(array_unique(array_map('intval', (array) $found)));
    }
}
