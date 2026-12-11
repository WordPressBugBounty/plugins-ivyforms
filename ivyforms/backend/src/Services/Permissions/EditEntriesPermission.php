<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Permissions;

use IvyForms\Common\Features\Features;

/**
 * The "Edit entries" permission (IVY-1335) and its release switch.
 *
 * While the switch is off, editing an entry needs "View entries", as it did before the
 * permission existed, and the permission is not offered. The key and its capability stay
 * registered, so grants survive a flip.
 *
 * Editing entries is an add-on feature (Pro, Essentials), so the permission is offered only
 * while an add-on reports through the ivyforms/permissions/edit_entries_available filter
 * that entries can be edited.
 */
final class EditEntriesPermission
{
    public const FLAG = 'edit-entries-permission';

    public const KEY = 'edit_entries_admin';

    public static function isEnabled(): bool
    {
        return Features::enabled(self::FLAG);
    }

    public static function isOffered(): bool
    {
        if (!self::isEnabled()) {
            return false;
        }

        /**
         * Whether an add-on can edit entries, so the "Edit entries" permission is offered.
         *
         * @param bool $available False unless an add-on provides entry editing.
         */
        return (bool) apply_filters('ivyforms/permissions/edit_entries_available', false);
    }
}
