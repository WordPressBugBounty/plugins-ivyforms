<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Common\Features;

/**
 * Release switches for user-facing features merged into main before they ship.
 *
 * Every feature that is not certain to ship in the next release is registered here as
 * {@code false} and wraps all of its entry points (REST routes, admin menus and pages,
 * JS/CSS enqueue, hook registrations, builder fields) in {@see Features::enabled()}.
 * On release, approved flags flip to {@code true} in one commit.
 *
 * This is the only registry: add-ons read it, so one slug turns a feature off everywhere.
 * QA sites override values with the {@code ivyforms/feature/{slug}} filter (see qa-flags/).
 *
 * A flag is a release switch, not a security boundary: never put secrets, keys or
 * licence logic behind it, and keep migrations of flagged features additive.
 */
class Features
{
    /**
     * Shipped default per feature slug, with ticket and target release in a comment.
     *
     * @var array<string, bool>
     */
    private const DEFAULTS = [
        'cl-and-or-groups'        => true, // IVY-1432, shipped in PRO 1.4
        'cl-set-field-value'      => true, // IVY-1419, shipped in PRO 1.4
        'review-before-submit'    => true, // IVY-1418, shipped in PRO 1.4
        'calculated-field-toggle' => true, // IVY-1640, shipped in PRO 1.4
        'mailerlite'              => true, // IVY-1405, shipped in PRO 1.5
        'slack'                   => true, // IVY-955, shipped in 1.5.3
        'hidden-field'            => true, // IVY-1453, shipped in 1.6
        'sticky-builder-header'   => true, // IVY-1631, shipped in 1.6
        'whats-new-page'          => true, // IVY-1455, shipped in 1.5.3
        'multilang-support'       => true, // IVY-1474, shipped in 1.5.3
        'repeater-field'          => true, // IVY-1353, shipped in PRO 1.4
        'gutenberg-block-styles'  => true, // IVY-242, shipped in 1.6
        'formula-fixes'           => true, // IVY-1700, shipped in PRO 1.4
        'form-availability'       => true, // IVY-1409, shipped in PRO 1.4
        'brevo'                   => true, // IVY-1406, shipped in PRO 1.5
        'save-and-continue'       => true, // IVY-1350, shipped in PRO 1.4
        'form-builder-history'    => true, // IVY-138, shipped in 1.6
        'header-notifications'    => true, // IVY-154, shipped in 1.6
        'ranking-field'           => true, // IVY-1404, shipped in PRO 1.5
        'coupons'                 => true, // IVY-1326, shipped in PRO 1.5
        'datetime-range-inputs'   => true, // IVY-1400, shipped in PRO 1.4
        'form-availability-limits' => true, // IVY-1417, shipped in PRO 1.4 (needs form-availability)
        'style-undo-redo'         => true, // IVY-1536, shipped in 1.6
        'cl-contains-operators'   => true, // IVY-1537, shipped in PRO 1.4
        'payments-pagination'     => true, // IVY-1747, shipped in 1.6
        'payments-search-status'  => true, // IVY-1749, shipped in 1.6
        'payments-customer-sort'  => true, // IVY-1750, shipped in 1.6
        'form-payment-currency'   => true, // IVY-1751, shipped in PRO 1.4
        'dashboard-page'          => true, // IVY-1529, shipped in 1.6
        'trash'                   => true, // IVY-1544, shipped in 1.6
        'file-access-permissions' => true, // IVY-1551, shipped in PRO 1.4
        'file-upload-password'    => true, // IVY-1552, shipped in PRO 1.4
        'survey-results'          => true, // IVY-1402, shipped in PRO 1.4
        'zapier-setup-link'       => true, // IVY-1715, shipped in PRO 1.4
        'user-registration'       => true, // IVY-1559, shipped in PRO 1.5
        'post-creation'           => true, // IVY-1560, shipped in PRO 1.5
        'abandoned-capture'       => true, // IVY-1454, shipped in PRO 1.5
        'quiz'                    => true, // IVY-1481, shipped in PRO 1.5
        'quiz-weighted'           => true, // IVY-1492, shipped in PRO 1.5 (needs quiz)
        'quiz-personality'        => true, // IVY-1498, shipped in PRO 1.5 (needs quiz)
        'placeholder-option-labels' => true, // IVY-1730, shipped in 1.7
        'payment-quantity-pairing' => true, // IVY-1761, shipped in PRO 1.5
        'google-fonts-setting'    => false, // IVY-1781, target release not set yet
        'trusted-proxy-ip'        => true, // IVY-1679, shipped in PRO 1.5
        'payments-narrow-screens' => true, // IVY-1753, shipped in PRO 1.5
        'dynamic-choices'         => true, // IVY-1561, shipped in 1.7
        'subscription-payments'   => false, // IVY-1797, Essentials, no fix version yet
        'multi-page-drag'         => true, // IVY-1543, shipped in 1.7
        'resend-notification'     => false, // IVY-1793, Essentials, no fix version yet
        'modal-form'              => false, // IVY-1792, target PRO 1.5
        'rtl-support'             => false, // IVY-1799, target 1.7
        'entry-history'           => false, // IVY-1776, no target release yet
        'auto-delete-entries'     => false, // IVY-1778, target release not set yet
        'personal-data-requests'  => false, // IVY-1777, Free, no fix version yet
        'email-verification'      => false, // IVY-1698, Essentials, no fix version yet
        'square'                  => false, // IVY-957, Free, waits for Square partner review
        'pdf-generator'           => false, // IVY-1572, no target release yet
        'edit-entries-permission' => true, // IVY-1335, shipped in PRO 1.5
        'hubspot'                 => true, // IVY-1407, shipped in PRO 1.5
        'activecampaign'          => true, // IVY-1408, shipped in PRO 1.5
        'shortcode-prefill'       => true, // IVY-1555, shipped in 1.7
        'url-prefill'             => true, // IVY-1556, shipped in 1.7
        'kit'                     => true, // IVY-1636, shipped in PRO 1.5
        'mailpoet'                => true, // IVY-1635, shipped in PRO 1.5
        'phone-preferred-countries' => false, // IVY-1780, Free, target 1.8
        'phone-default-country'   => false, // IVY-1779, Free, target 1.8
        'campaign-monitor'        => true, // IVY-1637, shipped in PRO 1.5
        'akismet'                 => true, // IVY-1638, shipped in 1.7
        'constant-contact'        => false, // IVY-1689, target PRO 1.5
    ];

    /**
     * Features built on top of another flagged feature, mapped to that feature. A feature
     * stays off while the one it builds on is off, whatever its own value or filter says.
     *
     * @var array<string, string>
     */
    private const REQUIRES = [
        'file-upload-password'   => 'file-access-permissions', // IVY-1552 serves files through IVY-1551 routes
        'quiz-weighted'          => 'quiz', // IVY-1492 is a scoring type of the IVY-1481 quiz
        'quiz-personality'       => 'quiz', // IVY-1498 is a scoring type of the IVY-1481 quiz
        'auto-delete-entries'    => 'trash', // IVY-1778 deletes on the IVY-1544 path that removes uploaded files
        'personal-data-requests' => 'trash', // IVY-1777 erases on the same path
    ];

    /**
     * Whether the feature identified by the slug is turned on.
     *
     * Unknown slugs are off, so a typo hides a feature instead of exposing it.
     */
    public static function enabled(string $slug): bool
    {
        $required = self::REQUIRES[$slug] ?? null;
        if ($required !== null && !self::enabled($required)) {
            return false;
        }

        $enabled = self::defaults()[$slug] ?? false;

        /**
         * Filter whether a flagged feature is turned on.
         *
         * @param bool $enabled
         */
        return (bool) apply_filters("ivyforms/feature/{$slug}", $enabled);
    }

    /**
     * Every registered slug with its current value, for the admin app.
     *
     * @return array<string, bool>
     */
    public static function all(): array
    {
        $flags = [];
        foreach (array_keys(self::defaults()) as $slug) {
            $flags[$slug] = self::enabled($slug);
        }

        return $flags;
    }

    /**
     * @return array<string, bool>
     */
    private static function defaults(): array
    {
        return self::DEFAULTS;
    }
}
