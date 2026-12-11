<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\ValueObjects\Form;

use IvyForms\Common\Features\Features;

/**
 * Form-level subscription settings (IVY-1797): charge the form's payment total on a repeating
 * schedule instead of once. Fields are kept by their index, so the settings survive a duplicated
 * or imported form.
 */
final class SubscriptionSettings
{
    public const FEATURE_FLAG = 'subscription-payments';

    public const INTERVAL_WEEK    = 'week';
    public const INTERVAL_MONTH   = 'month';
    public const INTERVAL_QUARTER = 'quarter';
    public const INTERVAL_YEAR    = 'year';

    public const INTERVALS = [self::INTERVAL_WEEK, self::INTERVAL_MONTH, self::INTERVAL_QUARTER, self::INTERVAL_YEAR];

    public const MAX_TRIAL_DAYS = 730;

    public const MAX_PLAN_NAME_LENGTH = 250;

    private bool $enabled = false;

    private string $planName = '';

    private string $interval = self::INTERVAL_MONTH;

    private int $trialDays = 0;

    /** Index of the Email field whose address the gateway keeps on the customer; 0 for none. */
    private int $customerEmailField = 0;

    /** Whether the visitor picks one-time or recurring in a choice field. */
    private bool $choiceEnabled = false;

    private int $choiceField = 0;

    /** The value of the choice field's option that means recurring; every other option is one-time. */
    private string $recurringOption = '';

    /**
     * @param mixed $settings Raw settings; anything but an array is ignored.
     */
    public function __construct($settings = null)
    {
        if (!is_array($settings)) {
            return;
        }

        $this->enabled = filter_var($settings['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->planName = self::text($settings['planName'] ?? '', self::MAX_PLAN_NAME_LENGTH);
        $interval = (string) ($settings['interval'] ?? '');
        $this->interval = in_array($interval, self::INTERVALS, true) ? $interval : self::INTERVAL_MONTH;
        $this->trialDays = self::wholeNumber($settings['trialDays'] ?? 0, self::MAX_TRIAL_DAYS);
        $this->customerEmailField = self::wholeNumber($settings['customerEmailField'] ?? 0, PHP_INT_MAX);
        $this->choiceEnabled = filter_var($settings['choiceEnabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->choiceField = self::wholeNumber($settings['choiceField'] ?? 0, PHP_INT_MAX);
        $this->recurringOption = self::text($settings['recurringOption'] ?? '', 255);
    }

    public static function isFeatureEnabled(): bool
    {
        return Features::enabled(self::FEATURE_FLAG);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getPlanName(): string
    {
        return $this->planName;
    }

    public function getInterval(): string
    {
        return $this->interval;
    }

    public function getTrialDays(): int
    {
        return $this->trialDays;
    }

    public function getCustomerEmailField(): int
    {
        return $this->customerEmailField;
    }

    public function isChoiceEnabled(): bool
    {
        return $this->choiceEnabled;
    }

    public function getChoiceField(): int
    {
        return $this->choiceField;
    }

    public function getRecurringOption(): string
    {
        return $this->recurringOption;
    }

    /**
     * Whether a form saved with these settings may start subscriptions: on, with a plan name.
     */
    public function isReady(): bool
    {
        return $this->enabled && $this->planName !== '';
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function toArray(): array
    {
        return [
            'enabled'            => $this->enabled,
            'planName'           => $this->planName,
            'interval'           => $this->interval,
            'trialDays'          => $this->trialDays,
            'customerEmailField' => $this->customerEmailField,
            'choiceEnabled'      => $this->choiceEnabled,
            'choiceField'        => $this->choiceField,
            'recurringOption'    => $this->recurringOption,
        ];
    }

    /**
     * @param mixed $value
     */
    private static function text($value, int $maxLength): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return mb_substr(trim(sanitize_text_field((string) $value)), 0, $maxLength);
    }

    /**
     * A whole number from 0 to $max; anything else is 0.
     *
     * @param mixed $value
     */
    private static function wholeNumber($value, int $max): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $max]]);

        return is_int($number) && !is_bool($value) ? $number : 0;
    }
}
