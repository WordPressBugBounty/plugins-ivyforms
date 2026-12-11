<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Security\Akismet;

use IvyForms\Common\Exceptions\ServiceUnavailableException;
use IvyForms\Common\Features\Features;
use IvyForms\Services\Payment\TokenEncryptionService;
use IvyForms\Services\Settings\SettingsService;
use IvyForms\Services\Translations\BackendStrings;

/**
 * The site's Akismet API key, kept in the `security.akismet` setting:
 *
 *  - `apiKey`: the key, encrypted. It leaves this class only decrypted for an API call, or masked.
 *  - `status`: `valid` or `invalid`, as Akismet answered when the key was saved.
 *
 * And the per-form count of rejected spam submissions, kept in an option of its own
 * ({@see self::REJECT_COUNTS_OPTION}): it changes with every rejected submission, so it stays out
 * of the autoloaded settings. Only the count is kept.
 */
class AkismetSettingsStore
{
    public const FEATURE_FLAG = 'akismet';

    public const STATUS_VALID = 'valid';
    public const STATUS_INVALID = 'invalid';
    public const STATUS_NONE = '';

    /** Form id => number of rejected spam submissions. Not autoloaded; removed on uninstall. */
    public const REJECT_COUNTS_OPTION = 'ivyforms_akismet_reject_counts';

    private const SETTING_CATEGORY = 'security';
    private const SETTING_KEY = 'akismet';
    private const KEY_MASK = '••••';
    private const KEY_MAX_LENGTH = 64;

    private SettingsService $settingsService;
    private TokenEncryptionService $tokenEncryptionService;
    private AkismetApiClient $akismetApiClient;

    public function __construct(
        SettingsService $settingsService,
        TokenEncryptionService $tokenEncryptionService,
        AkismetApiClient $akismetApiClient
    ) {
        $this->settingsService = $settingsService;
        $this->tokenEncryptionService = $tokenEncryptionService;
        $this->akismetApiClient = $akismetApiClient;
    }

    public static function isFeatureEnabled(): bool
    {
        return Features::enabled(self::FEATURE_FLAG);
    }

    /**
     * Whether a setting update from the admin UI is the Akismet key, which only this class may write.
     */
    public static function ownsSetting(string $settingCategoryKey, string $settingKey): bool
    {
        return $settingCategoryKey === self::SETTING_CATEGORY && $settingKey === self::SETTING_KEY;
    }

    /**
     * The decrypted key, or an empty string when none is saved or it cannot be decrypted.
     */
    public function getApiKey(): string
    {
        $encryptedKey = (string) ($this->getStoredSetting()['apiKey'] ?? '');

        return $this->tokenEncryptionService->decrypt($encryptedKey);
    }

    /**
     * @return string One of the STATUS_* constants. A saved key that cannot be decrypted is invalid.
     */
    public function getStatus(): string
    {
        $storedSetting = $this->getStoredSetting();
        if ((string) ($storedSetting['apiKey'] ?? '') === '') {
            return self::STATUS_NONE;
        }

        if ($this->getApiKey() === '') {
            return self::STATUS_INVALID;
        }

        return ($storedSetting['status'] ?? '') === self::STATUS_VALID
            ? self::STATUS_VALID
            : self::STATUS_INVALID;
    }

    /**
     * Whether submissions can be checked: the release flag is on and a valid key is saved.
     */
    public function isUsable(): bool
    {
        return self::isFeatureEnabled() && $this->getStatus() === self::STATUS_VALID;
    }

    /**
     * What the admin UI may know about the key: its status and a masked form, never the key.
     *
     * @return array{apiKey: string, status: string}
     */
    public function getPublicState(): array
    {
        $apiKey = $this->getApiKey();

        return [
            'apiKey' => $apiKey === '' ? '' : self::KEY_MASK . substr($apiKey, -4),
            'status' => $this->getStatus(),
        ];
    }

    /**
     * Verify the key with Akismet and save it with the answer. An empty key removes the saved one.
     * A key Akismet refuses is still saved, as invalid, so the settings screen can show the error.
     *
     * @param mixed $submittedKey The key as typed, or the masked form when it was not changed.
     *
     * @return array{apiKey: string, status: string}
     *
     * @throws ServiceUnavailableException When Akismet gave no answer; nothing is saved then.
     */
    public function saveApiKey($submittedKey): array
    {
        $apiKey = is_string($submittedKey) ? trim(sanitize_text_field($submittedKey)) : '';
        if ($apiKey !== '' && $apiKey === $this->getPublicState()['apiKey']) {
            // The masked key came back unchanged: verify the saved key again.
            $apiKey = $this->getApiKey();
        }

        if ($apiKey === '') {
            $this->writeKey('', self::STATUS_NONE);

            return $this->getPublicState();
        }

        $apiKey = substr($apiKey, 0, self::KEY_MAX_LENGTH);
        $verification = $this->akismetApiClient->verifyKey($apiKey);
        if ($verification === AkismetApiClient::KEY_UNREACHABLE) {
            throw new ServiceUnavailableException(
                BackendStrings::getSecurityStrings()['akismet_unreachable']
            );
        }

        $this->writeKey(
            $this->tokenEncryptionService->encrypt($apiKey),
            $verification === AkismetApiClient::KEY_VALID ? self::STATUS_VALID : self::STATUS_INVALID
        );

        return $this->getPublicState();
    }

    /**
     * Akismet stopped accepting the saved key (expired or revoked). The key stays saved, as
     * invalid, so the settings screen and the form settings show it and checks stop.
     */
    public function markKeyInvalid(): void
    {
        $this->settingsService->mergeSettingFieldsFromCurrent(
            self::SETTING_CATEGORY,
            self::SETTING_KEY,
            static function (): array {
                return ['status' => self::STATUS_INVALID];
            }
        );
    }

    /**
     * How many spam submissions of the form were rejected without being stored.
     */
    public function getRejectCount(int $formId): int
    {
        return max(0, (int) (self::getRejectCounts()[(string) $formId] ?? 0));
    }

    public function incrementRejectCount(int $formId): void
    {
        if ($formId <= 0) {
            return;
        }

        $rejectCounts = self::getRejectCounts();
        $rejectCounts[(string) $formId] = (int) ($rejectCounts[(string) $formId] ?? 0) + 1;
        update_option(self::REJECT_COUNTS_OPTION, $rejectCounts, false);
    }

    /**
     * @return array<string, mixed>
     */
    private static function getRejectCounts(): array
    {
        $rejectCounts = get_option(self::REJECT_COUNTS_OPTION, []);

        return is_array($rejectCounts) ? $rejectCounts : [];
    }

    /**
     * Write the key and its status.
     */
    private function writeKey(string $encryptedKey, string $status): void
    {
        $keyFields = ['apiKey' => $encryptedKey, 'status' => $status];

        $merged = $this->settingsService->mergeSettingFieldsFromCurrent(
            self::SETTING_CATEGORY,
            self::SETTING_KEY,
            static function () use ($keyFields): array {
                return $keyFields;
            }
        );

        if (!$merged) {
            // First save: there is no stored setting to merge into yet.
            $this->settingsService->setSetting(self::SETTING_CATEGORY, self::SETTING_KEY, $keyFields);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getStoredSetting(): array
    {
        $storedSetting = $this->settingsService->getSetting(self::SETTING_CATEGORY, self::SETTING_KEY);

        return is_array($storedSetting) ? $storedSetting : [];
    }
}
