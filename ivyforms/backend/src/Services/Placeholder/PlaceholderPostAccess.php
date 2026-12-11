<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Placeholder;

/**
 * Which posts the {{wp.post_*}} placeholders may expose: the post id or URL comes from the submitter,
 * so only a post they could open themselves.
 */
class PlaceholderPostAccess
{
    /**
     * Published post of a public post type, or one the given user may read (e.g. a private page).
     *
     * @param int $userId 0 for a visitor
     */
    public static function isReadableBy(\WP_Post $post, int $userId): bool
    {
        if ($post->post_status === 'publish' && is_post_type_viewable($post->post_type)) {
            return true;
        }

        return $userId > 0 && user_can($userId, 'read_post', $post->ID);
    }
}
