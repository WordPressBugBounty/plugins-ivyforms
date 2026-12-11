<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Form;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Features\Features;
use IvyForms\Entity\Form\Form;
use IvyForms\Services\Permissions\RoutePermissionService;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Form\PrivacySettings;

/**
 * Decides which privacy settings a form save may store.
 *
 * Turning the automatic deletion of old entries on, or changing its period, deletes entries
 * for good. So a save keeps the stored settings unless the caller sends different ones, the
 * feature is on, and the caller may delete entries of that form.
 */
class FormPrivacySettingsGuard
{
    private RoutePermissionService $routePermissionService;

    public function __construct(RoutePermissionService $routePermissionService)
    {
        $this->routePermissionService = $routePermissionService;
    }

    /**
     * The update payload of a form with the privacy settings this request may store.
     *
     * @param array<string,mixed> $rawParams Request payload to be sanitized.
     * @param int $formId Form id resolved from the route (URL placeholder).
     * @param object|null $storedForm The form as it is stored; null for an id that names none
     * @return array<string,mixed>
     * @throws ForbiddenException When the settings change and the user may not delete entries of the form
     */
    public function forUpdateRequest(array $rawParams, int $formId, ?object $storedForm): array
    {
        return self::resolve(
            $rawParams,
            self::storedOf($storedForm),
            function () use ($formId): bool {
                return $this->routePermissionService->canDeleteEntries($formId > 0 ? $formId : null);
            }
        );
    }

    /**
     * The payload with the privacy settings it may store next to the $stored ones. PHP callers
     * without a user to check ({@see \IvyForms\Services\API\IvyFormsAPI}) pass `__return_true`.
     *
     * @param array<string,mixed> $rawParams
     * @param callable(): bool $canDeleteEntries Asked only when the settings would change
     * @return array<string,mixed>
     * @throws ForbiddenException
     */
    public static function resolve(array $rawParams, PrivacySettings $stored, callable $canDeleteEntries): array
    {
        $incoming = $rawParams['privacySettings'] ?? null;
        $privacySettings = $stored->toArray()['privacySettings'];

        if (is_array($incoming) && !self::keepsStored($rawParams)) {
            // Deletion on with an unreadable period reads as off here; the sanitizer refuses it afterwards.
            if (!$stored->hasSameDeletion(new PrivacySettings($incoming)) && !$canDeleteEntries()) {
                throw new ForbiddenException(
                    BackendStrings::getSettingsFormBuilderStrings()['delete_old_entries_forbidden']
                );
            }

            $privacySettings[PrivacySettings::KEY_DELETE_OLD_ENTRIES] =
                $incoming[PrivacySettings::KEY_DELETE_OLD_ENTRIES];
            $privacySettings[PrivacySettings::KEY_DELETE_AFTER_DAYS] =
                $incoming[PrivacySettings::KEY_DELETE_AFTER_DAYS] ?? null;
        }

        $rawParams['privacySettings'] = self::withPersonalDataSettings($privacySettings, $incoming);

        return $rawParams;
    }

    /**
     * Whether a save writes the automatic deletion settings stored when it commits
     * ({@see \IvyForms\Repository\Form\FormRepositoryInterface::updateKeepingPrivacySettings()}):
     * it keeps them ({@see self::keepsStored()}) or sends the ones $stored, so it was not checked
     * against the permission to delete entries. A save that started before another one turned
     * automatic deletion off then does not turn it back on.
     *
     * @param array<string,mixed> $rawParams
     */
    public static function writesStored(array $rawParams, PrivacySettings $stored): bool
    {
        return self::keepsStored($rawParams)
            || $stored->hasSameDeletion(new PrivacySettings($rawParams['privacySettings']));
    }

    /**
     * Whether a save keeps the stored automatic deletion settings: the feature is off, or the
     * payload does not say whether deletion is on (left out, null, a string, an empty object, a
     * value that is not a boolean). Such settings change nothing: they must not read as "turn it off".
     *
     * @param array<string,mixed> $rawParams
     */
    public static function keepsStored(array $rawParams): bool
    {
        $incoming = $rawParams['privacySettings'] ?? null;

        return !Features::enabled(PrivacySettings::FEATURE_FLAG)
            || !is_array($incoming)
            || self::readBoolean($incoming[PrivacySettings::KEY_DELETE_OLD_ENTRIES] ?? null) === null;
    }

    /**
     * True or false for a boolean or a boolean string ("1", "false", "on", …), null for anything else.
     * filter_var() reads null and a blank string as false, so they are left out first.
     *
     * @param mixed $value
     */
    private static function readBoolean($value): ?bool
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    /**
     * The personal data settings delete nothing themselves (WordPress erases personal data only
     * for users who may), so editing the form is enough. Each one the request leaves out stays.
     *
     * @param array<string, mixed> $privacySettings
     * @param mixed $incoming
     * @return array<string, mixed>
     */
    private static function withPersonalDataSettings(array $privacySettings, $incoming): array
    {
        if (!Features::enabled(PrivacySettings::PERSONAL_DATA_FEATURE_FLAG) || !is_array($incoming)) {
            return $privacySettings;
        }

        foreach (PrivacySettings::PERSONAL_DATA_KEYS as $key) {
            if (array_key_exists($key, $incoming)) {
                $privacySettings[$key] = $incoming[$key];
            }
        }

        return $privacySettings;
    }

    /**
     * The privacy settings a loaded form has stored; the defaults for no form.
     */
    public static function storedOf(?object $form): PrivacySettings
    {
        return $form instanceof Form ? $form->getPrivacySettings() : new PrivacySettings();
    }
}
