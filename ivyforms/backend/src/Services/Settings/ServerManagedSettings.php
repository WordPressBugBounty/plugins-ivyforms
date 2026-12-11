<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Settings;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Settings that only IvyForms itself writes.
 *
 * A change to `general.version` makes the next admin request re-run plugin activation,
 * and the changelog versions decide when the changelog is shown. The generic setting
 * route never accepts them.
 */
final class ServerManagedSettings
{
    /**
     * @var array<string, array<string, true>>
     */
    private const KEYS = [
        'general' => [
            'version' => true,
            'changelog_lite_version' => true,
            'changelog_pro_version' => true,
        ],
    ];

    /**
     * @throws ForbiddenException
     */
    public static function assertClientWritable(string $category, string $option): void
    {
        if (isset(self::KEYS[$category][$option])) {
            throw new ForbiddenException(
                BackendStrings::getSettingsStrings()['settings_option_read_only']
            );
        }
    }
}
