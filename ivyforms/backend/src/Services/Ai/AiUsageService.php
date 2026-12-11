<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Ai;

/**
 * Counts successful AI requests per feature for usage tracking.
 *
 * The counts live in one non-autoloaded option that melograno/usage-tracker
 * reads at collect time and sends only when the site has opted in. Nothing
 * from the prompt or the AI response is stored.
 */
class AiUsageService
{
    /** WP option read by the usage tracker (IvyFormsFeatureTelemetry::AI_ACTIONS_OPTION). */
    public const OPTION = 'ivyforms_usage_ai_actions';

    /** POST /ai/generate-form — AI form generation. */
    public const FORM_GENERATION = 'ai_form_generation';

    /** POST /ai/generate-choices — AI choice generation. */
    public const CHOICE_GENERATION = 'ai_choice_generation';

    /**
     * Add one successful request to a feature's counter.
     *
     * @param string $feature One of the feature constants above.
     */
    public function record(string $feature): void
    {
        $counts = get_option(self::OPTION, []);
        if (!is_array($counts)) {
            $counts = [];
        }

        $counts[$feature] = (int) ($counts[$feature] ?? 0) + 1;
        update_option(self::OPTION, $counts, false);
    }
}
