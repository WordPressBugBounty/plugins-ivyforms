<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Repository\Media;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Which Media Library attachments a post uses.
 */
interface PostAttachmentUsageRepositoryInterface
{
    /**
     * The attachments of `$attachmentIds` that are attached to a post or set as a post's featured image.
     *
     * @param list<int> $attachmentIds
     * @return list<int>
     * @throws \IvyForms\Common\Exceptions\QueryExecutionException When the lookup fails
     */
    public function findUsedByPosts(array $attachmentIds): array;
}
