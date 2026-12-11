<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Settings;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Services\Permissions\IvyFormsAccess;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Rules for connection credentials stored under integrations and payment settings.
 *
 * OAuth tokens, client secrets and API keys are written by each integration's own
 * connect and disconnect flow. The generic setting routes never return them and
 * never accept them.
 */
final class SettingsCredentialPolicy
{
    /**
     * @var array<string, true>
     */
    private const CREDENTIAL_CATEGORIES = [
        'integrations' => true,
        'payment' => true,
    ];

    /**
     * @var array<string, true>
     */
    private const CREDENTIAL_KEYS = [
        'accessToken' => true,
        'refreshToken' => true,
        'tokenExpiresAt' => true,
        'clientSecret' => true,
        'secretKey' => true,
        'webhookSecret' => true,
        'apiKey' => true,
        'apiKeyHash' => true,
    ];

    public static function isCredentialCategory(string $category): bool
    {
        return isset(self::CREDENTIAL_CATEGORIES[$category]);
    }

    /**
     * Credentials are never written through the generic setting route. Settings
     * delegates may only toggle integrations and payment methods on or off; other
     * changes need an administrator.
     *
     * @param mixed $value
     *
     * @throws ForbiddenException
     */
    public static function assertCanWrite(string $category, $value): void
    {
        if (!self::isCredentialCategory($category)) {
            return;
        }

        if (self::containsCredentialKeys($value)) {
            throw new ForbiddenException(
                BackendStrings::getSettingsStrings()['settings_credentials_not_editable']
            );
        }

        if (!IvyFormsAccess::hasImplicitElevatedAccess() && !self::isEnabledToggle($value)) {
            throw new ForbiddenException(
                BackendStrings::getSettingsStrings()['settings_permission_denied']
            );
        }
    }

    /**
     * Remove credential fields from a setting value before it is returned.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    public static function redact(string $category, $value)
    {
        if (!self::isCredentialCategory($category) || !is_array($value)) {
            return $value;
        }

        $redacted = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && isset(self::CREDENTIAL_KEYS[$key])) {
                continue;
            }
            $redacted[$key] = is_array($item) ? self::redact($category, $item) : $item;
        }

        return $redacted;
    }

    /**
     * @param mixed $value
     */
    public static function containsCredentialKeys($value): bool
    {
        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $key => $item) {
            if (is_string($key) && isset(self::CREDENTIAL_KEYS[$key])) {
                return true;
            }
            if (self::containsCredentialKeys($item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * True for the `{ enabled: bool }` toggle the settings screens send.
     *
     * @param mixed $value
     */
    public static function isEnabledToggle($value): bool
    {
        return is_array($value) && array_keys($value) === ['enabled'];
    }
}
