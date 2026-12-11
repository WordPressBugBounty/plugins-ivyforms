<?php

namespace IvyForms\Common\Helpers;

use IvyForms\Common\Features\Features;

/**
 * Country settings stored on the Phone field.
 */
class PhoneCountryHelper
{
    /**
     * Release flag of the Phone field "Preferred countries" setting.
     */
    public const PREFERRED_COUNTRIES_FEATURE = 'phone-preferred-countries';

    /**
     * Release flag of the Phone field "Default country" setting.
     */
    public const DEFAULT_COUNTRY_FEATURE = 'phone-default-country';

    /**
     * Upper bound for a stored list. There are fewer countries than this.
     */
    private const MAX_COUNTRY_CODES = 250;

    /**
     * The release flags of both settings, for the public form. The settings stay stored whatever
     * the flags say, so a field saved while a flag is off keeps them; the form applies them only
     * while their flag is on.
     *
     * @return array<string, bool>
     */
    public static function featureFlags(): array
    {
        return [
            self::DEFAULT_COUNTRY_FEATURE     => Features::enabled(self::DEFAULT_COUNTRY_FEATURE),
            self::PREFERRED_COUNTRIES_FEATURE => Features::enabled(self::PREFERRED_COUNTRIES_FEATURE),
        ];
    }

    /**
     * Whether a new Phone field starts with auto country detection turned on. Detection sends the
     * visitor's IP address to a third-party service, so it is opt-in once a default country can be set.
     */
    public static function autoDetectByDefault(): bool
    {
        return !Features::enabled(self::DEFAULT_COUNTRY_FEATURE);
    }

    /**
     * Keep a two-letter country code, upper-cased. Anything else is empty.
     *
     * @param mixed $countryCode
     */
    public static function sanitizeCountryCode($countryCode): string
    {
        if (!is_string($countryCode)) {
            return '';
        }

        $normalizedCode = strtoupper(trim($countryCode));

        return preg_match('/^[A-Z]{2}$/', $normalizedCode) === 1 ? $normalizedCode : '';
    }

    /**
     * Keep the two-letter country codes, upper-cased and unique, in the order they were given.
     *
     * @param mixed $countryCodes
     *
     * @return string[]
     */
    public static function sanitizeCountryCodes($countryCodes): array
    {
        if (!is_array($countryCodes)) {
            return [];
        }

        $sanitizedCodes = [];
        foreach ($countryCodes as $countryCode) {
            $normalizedCode = self::sanitizeCountryCode($countryCode);
            if ($normalizedCode === '' || in_array($normalizedCode, $sanitizedCodes, true)) {
                continue;
            }

            $sanitizedCodes[] = $normalizedCode;
            if (count($sanitizedCodes) >= self::MAX_COUNTRY_CODES) {
                break;
            }
        }

        return $sanitizedCodes;
    }
}
