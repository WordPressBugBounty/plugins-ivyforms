<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Payment\Subscription;

final class SubscriptionSummary
{
    /**
     * What the visitor's page needs to state the repeating schedule under the confirmation
     * (IVY-1797); nothing for a one-time payment.
     *
     * @param array<string, mixed> $paymentOutcome
     * @return array<string, array<string, int|string|null>>
     */
    public static function fromPaymentOutcome(array $paymentOutcome): array
    {
        $subscription = $paymentOutcome['subscription'] ?? null;
        if (!is_array($subscription) || !is_array($subscription['request'] ?? null)) {
            return [];
        }

        $trialEndsAt = $subscription['trialEndsAt'] ?? null;

        return [
            'subscription' => [
                'planName'    => (string) ($subscription['request']['planName'] ?? ''),
                'amountMinor' => (int) ($subscription['request']['amountMinor'] ?? 0),
                'currency'    => (string) ($subscription['request']['currency'] ?? ''),
                'interval'    => (string) ($subscription['request']['interval'] ?? ''),
                'status'      => (string) ($subscription['status'] ?? ''),
                // The visitor's page shows the date in the site's format.
                'trialEndsAt' => is_numeric($trialEndsAt) && (int) $trialEndsAt > 0
                    ? wp_date((string) get_option('date_format'), (int) $trialEndsAt)
                    : null,
            ],
        ];
    }
}
