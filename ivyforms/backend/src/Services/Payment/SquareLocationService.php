<?php

namespace IvyForms\Services\Payment;

use IvyForms\Services\Settings\SettingsService;

/**
 * Which Square location of the connected seller the payments are taken at.
 */
class SquareLocationService
{
    private SquarePaymentService $squarePaymentService;
    private SettingsService $settingsService;

    public function __construct(SquarePaymentService $squarePaymentService, SettingsService $settingsService)
    {
        $this->squarePaymentService = $squarePaymentService;
        $this->settingsService = $settingsService;
    }

    /**
     * The location a newly connected site charges at: the seller's main location when it can take
     * card payments, otherwise the first one that can.
     *
     * @return array<string, mixed>
     */
    public function getPrimaryLocation(): array
    {
        $locations = $this->squarePaymentService->getLocations();
        if (empty($locations)) {
            return [];
        }

        $usableLocations = array_values(array_filter($locations, [$this, 'canTakeCardPayments']));
        if ($usableLocations === []) {
            return $locations[0];
        }

        // The seller's main location is the default. Another one can be chosen in the settings.
        $mainLocationId = $this->getMainLocationId();
        foreach ($usableLocations as $location) {
            if ((string) ($location['id'] ?? '') === $mainLocationId) {
                return $location;
            }
        }

        return $usableLocations[0];
    }

    /**
     * Locations the seller can charge cards at, for the location choice in the settings.
     *
     * @return array<int, array{id: string, name: string, currency: string}>
     */
    public function getSelectableLocations(): array
    {
        $selectable = [];
        foreach ($this->squarePaymentService->getLocations() as $location) {
            if (!$this->canTakeCardPayments($location)) {
                continue;
            }

            $selectable[] = [
                'id' => (string) ($location['id'] ?? ''),
                'name' => (string) ($location['name'] ?? ''),
                'currency' => strtoupper((string) ($location['currency'] ?? '')),
            ];
        }

        return $selectable;
    }

    /**
     * Charge at another location of the connected seller. The currency follows the location.
     */
    public function selectLocation(string $locationId): bool
    {
        if ($locationId === '' || empty($this->squarePaymentService->getSquareSettings()['connected'])) {
            return false;
        }

        foreach ($this->getSelectableLocations() as $location) {
            if ($location['id'] !== $locationId) {
                continue;
            }

            // Read after the listing: it can refresh the tokens, and an earlier copy would put the old ones back.
            $settings = $this->squarePaymentService->getSquareSettings();
            $settings['locationId'] = $location['id'];
            $settings['locationName'] = $location['name'];
            $settings['currency'] = $location['currency'] !== '' ? $location['currency'] : 'USD';
            $this->settingsService->setSetting('payment', 'square', $settings);

            return true;
        }

        return false;
    }

    /**
     * @param mixed $location
     */
    private function canTakeCardPayments($location): bool
    {
        if (!is_array($location) || (string) ($location['id'] ?? '') === '') {
            return false;
        }

        $capabilities = is_array($location['capabilities'] ?? null) ? $location['capabilities'] : [];

        return (string) ($location['status'] ?? '') === 'ACTIVE'
            && in_array('CREDIT_CARD_PROCESSING', $capabilities, true);
    }

    private function getMainLocationId(): string
    {
        $accessToken = $this->squarePaymentService->getDecryptedAccessToken();
        if ($accessToken === '') {
            return '';
        }

        $response = wp_remote_get(
            SquareEnvironment::getApiBaseUrl() . '/locations/main',
            [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Square-Version' => SquareEnvironment::API_VERSION,
                ],
                'timeout' => 30,
            ]
        );

        if (is_wp_error($response)) {
            return '';
        }

        $decoded = json_decode((string) wp_remote_retrieve_body($response), true);

        return is_array($decoded) ? (string) ($decoded['location']['id'] ?? '') : '';
    }
}
