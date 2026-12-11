<?php

namespace IvyForms\ValueObjects\Form;

use IvyForms\Common\Constants\SupportedCurrencyCodes;
use IvyForms\Services\Template\TemplateDefaults;

/**
 * Form-level payment settings: the currency of product fields and totals, and whether the total
 * is charged as a subscription ({@see SubscriptionSettings}).
 */
final class PaymentSettings
{
    private string $currency;

    private SubscriptionSettings $subscription;

    /**
     * @param array<string, mixed>|null $settings Raw settings (typically already sanitized).
     */
    public function __construct($settings = null)
    {
        if (!is_array($settings) || empty($settings)) {
            $settings = TemplateDefaults::getDefaultPaymentSettings();
        }

        $code = isset($settings['currency'])
            ? strtoupper(trim((string) $settings['currency']))
            : SupportedCurrencyCodes::DEFAULT_CODE;
        $this->currency = SupportedCurrencyCodes::isAllowed($code) ? $code : SupportedCurrencyCodes::DEFAULT_CODE;
        $this->subscription = new SubscriptionSettings($settings['subscription'] ?? null);
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $code): void
    {
        $normalized = strtoupper(trim($code));
        $this->currency = SupportedCurrencyCodes::isAllowed($normalized)
            ? $normalized
            : SupportedCurrencyCodes::DEFAULT_CODE;
    }

    public function getSubscription(): SubscriptionSettings
    {
        return $this->subscription;
    }

    /**
     * The subscription settings are left out while their feature is off, so the unreleased
     * feature shows nowhere. A form saved with a subscription on keeps them, so saving that form
     * with the flag off does not lose them.
     *
     * @return mixed[]
     */
    public function toArray(): array
    {
        $paymentSettings = ['currency' => $this->currency];
        if ($this->subscription->isEnabled() || SubscriptionSettings::isFeatureEnabled()) {
            $paymentSettings['subscription'] = $this->subscription->toArray();
        }

        return ['paymentSettings' => $paymentSettings];
    }
}
