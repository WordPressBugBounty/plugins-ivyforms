<?php

/**
 * Settings hook for settings
 */

namespace IvyForms\Services\Settings;

/**
 * Class SettingsService
 *
 * @package IvyForms\Services\Settings
 */
class SettingsService
{
    /**
     * Server-managed integration keys that clients must not overwrite.
     *
     * @var array<string, array<int, string>>
     */
    private const INTEGRATION_PROTECTED_KEYS = [
        'slack' => [
            'accessToken',
            'connected',
            'teamId',
            'teamName',
            'botUserId',
            'disconnectedRemotely',
        ],
    ];

    /** @var array|mixed */
    private $settingsCache;

    /**
     * @var array<string, string>  // Define that both keys and values are strings
     * */
    private static array $wpSettings = [
        'dateFormat'     => 'date_format',
        'timeFormat'     => 'time_format',
        'startOfWeek'    => 'start_of_week',
        'timeZoneString' => 'timezone_string',
        'gmtOffset'      => 'gmt_offset',
        'adminEmail'     => 'admin_email',
    ];

    /**
     * SettingsService constructor.
     */
    public function __construct()
    {
        $this->settingsCache = json_decode(get_option('ivyforms_settings'), true);
        if (!is_array($this->settingsCache)) {
            $this->settingsCache = [];
        }

        $this->refreshWordPressSettingsCache();
    }

    /**
     * @return array<string, mixed>
     */
    private function readStoredSettings(): array
    {
        $stored = json_decode((string) get_option('ivyforms_settings'), true);

        return is_array($stored) ? $stored : [];
    }

    /**
     * @param array<string, mixed> $stored
     */
    private function writeStoredSettings(array $stored): void
    {
        update_option('ivyforms_settings', json_encode($stored));
    }

    private function refreshWordPressSettingsCache(): void
    {
        if (!isset($this->settingsCache['wordpress']) || !is_array($this->settingsCache['wordpress'])) {
            $this->settingsCache['wordpress'] = [];
        }

        foreach (self::$wpSettings as $setting => $wpSetting) {
            $this->settingsCache['wordpress'][$setting] = get_option($wpSetting);
        }
    }

    /**
     * @param string $settingCategoryKey
     * @param string $settingKey
     *
     * @return mixed
     */
    public function getSetting(string $settingCategoryKey, string $settingKey)
    {
        return $this->settingsCache[$settingCategoryKey][$settingKey] ?? null;
    }

    /**
     * WordPress admin email, or an empty string when the option is missing.
     */
    public function getAdminEmail(): string
    {
        $adminEmail = $this->getSetting('wordpress', 'adminEmail');

        return is_string($adminEmail) ? $adminEmail : '';
    }

    /**
     * WordPress date and time formats used by admin and public scripts.
     *
     * @return array{dateFormat: string, timeFormat: string, dateTimeFormat: string}
     */
    public function getDateTimeFormats(): array
    {
        $dateFormat = $this->getSetting('wordpress', 'dateFormat');
        $timeFormat = $this->getSetting('wordpress', 'timeFormat');
        $dateFormat = is_string($dateFormat) ? $dateFormat : '';
        $timeFormat = is_string($timeFormat) ? $timeFormat : '';

        return [
            'dateFormat'     => $dateFormat,
            'timeFormat'     => $timeFormat,
            'dateTimeFormat' => trim($dateFormat . ' ' . $timeFormat),
        ];
    }

    /**
     * @param string $settingCategoryKey
     *
     * @return mixed
     */
    public function getCategorySettings(string $settingCategoryKey)
    {
        return $this->settingsCache[$settingCategoryKey] ?? null;
    }

    /**
     * @return mixed[]
     */
    public function getAllSettings(): array
    {
        return $this->settingsCache;
    }

    /**
     * Return settings for frontend
     *
     * @return mixed[]
     */
    public function getFrontendSettings(): array
    {
//        $capabilities = [];
//
//        if (is_admin()) {
//            $currentScreenId = get_current_screen()->id;
//
//            $currentScreen = substr($currentScreenId, strrpos($currentScreenId, '-') + 1);
//
//            $capabilities = [
//                'canRead'        => current_user_can('ivyforms_read_' . $currentScreen),
//                'canReadOthers'  => current_user_can('ivyforms_read_others_' . $currentScreen),
//                'canWrite'       => current_user_can('ivyforms_write_' . $currentScreen),
//                'canWriteOthers' => current_user_can('ivyforms_write_others_' . $currentScreen),
//                'canDelete'      => current_user_can('ivyforms_delete_' . $currentScreen),
//                'canWriteStatus' => current_user_can('ivyforms_write_status_' . $currentScreen),
//            ];
//        }

        return [
            //'capabilities' => $capabilities,
            'general'      => [
                'fullscreen' => $this->getSetting('general', 'fullscreen'),
            ],
            'wordpress'    => [
                'dateFormat'  => $this->getSetting('wordpress', 'dateFormat'),
                'timeFormat'  => $this->getSetting('wordpress', 'timeFormat'),
                'startOfWeek' => (int)$this->getSetting('wordpress', 'startOfWeek'),
                'timezone'    => $this->getSetting('wordpress', 'timeZoneString'),
            ],
        ];
    }

    /**
     * @param string $settingCategoryKey
     * @param string $settingKey
     * @param mixed  $settingValue
     *
     * @return void
     */
    public function setSetting(string $settingCategoryKey, string $settingKey, $settingValue)
    {
        if ($settingCategoryKey === 'integrations' && is_array($settingValue)) {
            $existing = $this->getSetting($settingCategoryKey, $settingKey);
            if (is_array($existing)) {
                $settingValue = array_merge($existing, $settingValue);
            }
        }

        $stored = $this->readStoredSettings();

        if (!isset($stored[$settingCategoryKey]) || !is_array($stored[$settingCategoryKey])) {
            $stored[$settingCategoryKey] = [];
        }

        $stored[$settingCategoryKey][$settingKey] = $settingValue;
        $this->settingsCache = $stored;
        $this->refreshWordPressSettingsCache();
        $this->writeStoredSettings($stored);
    }

    /**
     * Atomically merge fields when selected current values still match.
     *
     * @param string $settingCategoryKey
     * @param string $settingKey
     * @param array<string, mixed> $expectedFields
     * @param array<string, mixed> $updatedFields
     * @return bool
     */
    public function mergeSettingFieldsIfCurrent(
        string $settingCategoryKey,
        string $settingKey,
        array $expectedFields,
        array $updatedFields
    ): bool {
        return $this->mergeSettingFieldsFromCurrent(
            $settingCategoryKey,
            $settingKey,
            function (array $currentSetting) use ($expectedFields, $updatedFields): ?array {
                return $this->settingFieldsMatch($currentSetting, $expectedFields) ? $updatedFields : null;
            }
        );
    }

    /**
     * Atomically merge the fields that $fieldsFor() derives from the setting as it is
     * stored now, not as this request read it ({@see SettingsCompareAndSwap::mergeFields()}).
     *
     * @param callable(array<string, mixed>): (array<string, mixed>|null) $fieldsFor Returns the
     *        fields to merge, or null to leave the setting alone.
     */
    public function mergeSettingFieldsFromCurrent(
        string $settingCategoryKey,
        string $settingKey,
        callable $fieldsFor
    ): bool {
        $settings = SettingsCompareAndSwap::mergeFields($settingCategoryKey, $settingKey, $fieldsFor);
        if ($settings === null) {
            return false;
        }

        $this->settingsCache = $settings;
        $this->refreshWordPressSettingsCache();

        return true;
    }

    /**
     * @param array<string, mixed> $currentSetting
     * @param array<string, mixed> $expectedFields
     */
    private function settingFieldsMatch(array $currentSetting, array $expectedFields): bool
    {
        foreach ($expectedFields as $field => $expectedValue) {
            $currentValue = $currentSetting[$field] ?? null;
            if (is_bool($expectedValue)) {
                $currentValue = filter_var($currentValue, FILTER_VALIDATE_BOOLEAN);
            }

            if ($currentValue !== $expectedValue) {
                return false;
            }
        }

        return true;
    }

    /**
     * Update a client-provided setting without allowing server-managed
     * integration values to be overwritten or removed.
     *
     * @param mixed $settingValue
     */
    public function setClientSetting(string $settingCategoryKey, string $settingKey, $settingValue): void
    {
        $protectedKeys = $settingCategoryKey === 'integrations'
            ? $this->getProtectedIntegrationKeys()[$settingKey] ?? []
            : [];

        // Only an object can be merged around the server-managed keys. Any other value (null,
        // a string, a number) would replace the whole slice, so it changes nothing instead.
        if ($protectedKeys !== [] && !is_array($settingValue)) {
            $settingValue = [];
        }

        if ($settingCategoryKey === 'integrations' && is_array($settingValue)) {
            foreach ($protectedKeys as $protectedKey) {
                unset($settingValue[$protectedKey]);
            }

            $persistedValue = $this->readStoredSettings()[$settingCategoryKey][$settingKey] ?? null;
            if (is_array($persistedValue)) {
                $settingValue = array_merge($persistedValue, $settingValue);
            }
        }

        $this->setSetting($settingCategoryKey, $settingKey, $settingValue);
    }

    /**
     * Server-managed keys per integration, including those add-ons register. The
     * settings response may carry a redacted copy of such a key (an account list
     * without its secrets), and a client save that echoes it back must not replace
     * the stored value. Lite's own keys always stay protected.
     *
     * @return array<array-key, list<string>>
     */
    private function getProtectedIntegrationKeys(): array
    {
        $filtered = apply_filters(
            'ivyforms/global/settings/protected_integration_keys',
            self::INTEGRATION_PROTECTED_KEYS
        );

        // Only string keys can be unset from the saved value; anything else is dropped.
        $protected = array_map(
            static function ($keys): array {
                return array_values(array_filter((array) $keys, 'is_string'));
            },
            is_array($filtered) ? $filtered : []
        );

        foreach (self::INTEGRATION_PROTECTED_KEYS as $integration => $keys) {
            $protected[$integration] = array_values(array_unique(array_merge($keys, $protected[$integration] ?? [])));
        }

        return $protected;
    }

    /**
     * @param string $settingCategoryKey
     * @param mixed  $settingValue
     *
     * @return void
     */
    public function setCategorySettings(string $settingCategoryKey, $settingValue)
    {
        $stored = $this->readStoredSettings();
        $stored[$settingCategoryKey] = $settingValue;
        $this->settingsCache = $stored;
        $this->refreshWordPressSettingsCache();
        $this->writeStoredSettings($stored);
    }

    /**
     * Get all settings
     *
     * Specify that $settings is an associative array with string keys and mixed values
     * @param array<string, mixed> $settings
     *
     */
    public function setAllSettings(array $settings): void
    {
        $stored = $this->readStoredSettings();

        foreach ($settings as $settingCategoryKey => $settingValues) {
            $stored[$settingCategoryKey] = $settingValues;
        }

        $this->settingsCache = $stored;
        $this->refreshWordPressSettingsCache();
        $this->writeStoredSettings($stored);
    }
}
