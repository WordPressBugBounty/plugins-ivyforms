<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Payment\Subscription;

use IvyForms\Entity\Form\Form;
use IvyForms\Services\InstallActions\Migrations\EnsureSubscriptionSchema;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Form\SubscriptionSettings;
use WP_Error;

/**
 * Decides whether a paid submission starts a subscription, and with what (IVY-1797).
 */
class SubscriptionCheckout
{
    /**
     * The subscription a submission starts; null when it is a one-time payment.
     *
     * @param array<int, object> $formFields
     * @param array<string, mixed> $submissionByTypeIndex Submitted values keyed `{type}_{index}`
     * @return SubscriptionRequest|WP_Error|null WP_Error when the form charges subscriptions but
     *         they cannot be taken now ({@see self::canTakeSubscriptions()})
     */
    public function requestFor(
        Form $form,
        array $formFields,
        array $submissionByTypeIndex,
        int $amountMinor,
        string $currency
    ) {
        $settings = $form->getPaymentSettings()->getSubscription();
        if (!$settings->isReady() || $amountMinor <= 0) {
            return null;
        }

        if ($settings->isChoiceEnabled() && !$this->choseRecurring($settings, $formFields, $submissionByTypeIndex)) {
            return null;
        }

        if (!$this->canTakeSubscriptions($form)) {
            // Never fall back to a one-time charge for a form set up to charge on a schedule.
            return new WP_Error(
                'ivyforms_subscription_unavailable',
                BackendStrings::getPaymentStrings()['subscription_unavailable']
            );
        }

        return new SubscriptionRequest(
            $settings->getPlanName(),
            $settings->getInterval(),
            $settings->getTrialDays(),
            $amountMinor,
            $currency,
            $this->customerEmail($settings, $formFields, $submissionByTypeIndex)
        );
    }

    /**
     * Whether a subscription can be started now: the feature is on (a form saved while it was on
     * keeps its settings after it is turned off), the add-on that charges subscriptions takes them,
     * and the subscriptions table is in place. The gateway charges before the subscription is
     * stored, so without the table it would be kept as a one-time payment.
     */
    private function canTakeSubscriptions(Form $form): bool
    {
        if (!SubscriptionSettings::isFeatureEnabled()) {
            return false;
        }

        /**
         * Whether the site can take subscriptions; the add-on that charges them turns it on.
         *
         * @since 1.7.0
         *
         * Arguments:
         * - bool $available
         * - Form $form
         */
        if (!apply_filters('ivyforms/payment/subscriptions_available', false, $form)) {
            return false;
        }

        return EnsureSubscriptionSchema::ensureCurrent();
    }

    /**
     * @param array<int, object> $formFields
     * @param array<string, mixed> $submissionByTypeIndex
     */
    private function choseRecurring(
        SubscriptionSettings $settings,
        array $formFields,
        array $submissionByTypeIndex
    ): bool {
        $value = self::submittedValue($settings->getChoiceField(), null, $formFields, $submissionByTypeIndex);
        if (is_array($value)) {
            $value = reset($value);
        }

        return $settings->getRecurringOption() !== ''
            && is_scalar($value)
            && trim((string) $value) === $settings->getRecurringOption();
    }

    /**
     * @param array<int, object> $formFields
     * @param array<string, mixed> $submissionByTypeIndex
     */
    private function customerEmail(
        SubscriptionSettings $settings,
        array $formFields,
        array $submissionByTypeIndex
    ): string {
        $value = self::submittedValue($settings->getCustomerEmailField(), 'email', $formFields, $submissionByTypeIndex);

        return is_scalar($value) ? sanitize_email((string) $value) : '';
    }

    /**
     * The submitted value of the form's top-level field with that index.
     *
     * @param array<int, object> $formFields
     * @param array<string, mixed> $submissionByTypeIndex
     * @return mixed Null when the form has no such field or it was left empty
     */
    private static function submittedValue(
        int $fieldIndex,
        ?string $type,
        array $formFields,
        array $submissionByTypeIndex
    ) {
        if ($fieldIndex <= 0) {
            return null;
        }

        foreach ($formFields as $field) {
            if (
                (int) $field->getIndex() !== $fieldIndex
                || ($type !== null && $field->getType() !== $type)
                || (method_exists($field, 'getParentId') && $field->getParentId())
            ) {
                continue;
            }

            return $submissionByTypeIndex[$field->getType() . '_' . $fieldIndex] ?? null;
        }

        return null;
    }
}
