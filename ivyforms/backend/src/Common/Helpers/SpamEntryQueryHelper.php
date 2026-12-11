<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Common\Helpers;

use IvyForms\Entity\Entry\Entry;

/**
 * SQL pieces for spam entries (Akismet, IVY-1638).
 */
class SpamEntryQueryHelper
{
    /**
     * SQL condition that leaves spam entries out. A row without a status is not spam.
     *
     * @param string $columnPrefix Table alias with its dot (e.g. `e.`), or empty.
     */
    public static function notSpamClause(string $columnPrefix = ''): string
    {
        return "NOT ({$columnPrefix}status <=> '" . Entry::STATUS_SPAM . "')";
    }
}
