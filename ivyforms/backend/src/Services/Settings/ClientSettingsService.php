<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Settings;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\ServiceUnavailableException;
use IvyForms\Services\Security\Akismet\AkismetSettingsStore;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\Services\Usage\UsageTrackingService;

/**
 * Applies a single setting change requested from the admin UI.
 *
 * @package IvyForms\Services\Settings
 */
class ClientSettingsService
{
    private SettingsService $settingsService;
    private UsageTrackingService $usageTrackingService;
    private AkismetSettingsStore $akismetSettingsStore;

    public function __construct(
        SettingsService $settingsService,
        UsageTrackingService $usageTrackingService,
        AkismetSettingsStore $akismetSettingsStore
    ) {
        $this->settingsService = $settingsService;
        $this->usageTrackingService = $usageTrackingService;
        $this->akismetSettingsStore = $akismetSettingsStore;
    }

    /**
     * Save a client-editable setting and return its stored value.
     *
     * @param mixed $settingValue
     *
     * @return mixed
     *
     * @throws InvalidArgumentException|ServiceUnavailableException
     */
    public function update(string $settingCategoryKey, string $settingKey, $settingValue)
    {
        // The Akismet key is verified and encrypted by its store; the client never writes it raw.
        if (AkismetSettingsStore::ownsSetting($settingCategoryKey, $settingKey)) {
            if (!AkismetSettingsStore::isFeatureEnabled()) {
                throw new InvalidArgumentException(
                    BackendStrings::getSettingsStrings()['settings_category_or_option_missing']
                );
            }

            return $this->akismetSettingsStore->saveApiKey(
                is_array($settingValue) ? ($settingValue['apiKey'] ?? '') : ''
            );
        }

        // Usage tracking is persisted by the collector, not in the settings option.
        if ($settingCategoryKey === 'general' && $settingKey === 'usageTrackingEnabled') {
            $updatedSettings = $this->usageTrackingService->updateSettings([
                'usageTrackingEnabled' => (bool) $settingValue,
            ]);

            return $updatedSettings['usageTrackingEnabled'];
        }

        $this->settingsService->setClientSetting($settingCategoryKey, $settingKey, $settingValue);

        return $this->settingsService->getSetting($settingCategoryKey, $settingKey);
    }
}
