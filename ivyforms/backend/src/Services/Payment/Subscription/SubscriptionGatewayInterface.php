<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Payment\Subscription;

use IvyForms\Entity\Form\Form;
use IvyForms\Services\Payment\PaymentChargeResult;

// phpcs:disable PSR1.Files.SideEffects
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * A payment gateway that can charge a submission on a repeating schedule (IVY-1797).
 * Gateways register through `ivyforms/payment/register_gateways` as usual; the ones that also
 * implement this interface take subscriptions.
 */
interface SubscriptionGatewayInterface
{
    /**
     * Start the subscription, or finish one whose first charge needed customer action.
     *
     * A result that succeeded or requires action carries the subscription through
     * {@see PaymentChargeResult::withSubscription()}. Its transaction id is the first charge,
     * or the gateway's subscription id while a trial means nothing is charged yet.
     *
     * @param array<string, mixed> $rawParams
     * @param array<int, object> $formFields
     * @param array<string, mixed> $submissionData
     */
    public function processSubscription(
        array $rawParams,
        Form $form,
        array $formFields,
        array $submissionData,
        object $paymentField,
        SubscriptionRequest $request
    ): PaymentChargeResult;
}
