<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

use IvyForms\Common\Features\Features;

/**
 * Release switch for file access permissions (IVY-1551).
 *
 * While it is off, entry uploads behave as before: they are stored in the public
 * uploads tree, no private directory is created and no stored file is moved, the
 * download and signed-link routes are not registered, notification emails carry the
 * stored URLs, and the "View/Download uploaded files" permission is not offered.
 * The permission key and its capability stay registered, so grants survive a flip.
 */
final class UploadedFileAccessFeature
{
    public const FLAG = 'file-access-permissions';

    public static function isEnabled(): bool
    {
        return Features::enabled(self::FLAG);
    }
}
