<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Shortcode;

use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Common\Features\Features;
use IvyForms\Common\Helpers\FieldHelper;
use IvyForms\Services\API\IvyFormsAPI;
use IvyForms\Services\Field\DynamicChoicesService;
use IvyForms\Services\Form\Style\FormStyleService;
use IvyForms\Services\Shortcode\Helpers\ShortcodeFrontendAssets;
use IvyForms\Services\Shortcode\Helpers\ShortcodeHelper;
use IvyForms\Services\Shortcode\Helpers\ShortcodeTranslationHelper;

/**
 * Class ShortcodeService
 *
 * @package IvyForms\Services\Shortcode
 */
class ShortcodeService
{
    public static int $counter = 0;
    /**
     * Array keyed by unique render counters (string) -> payload array
     *
     * @var array<string, array<string, mixed>>
     */
    public static array $formList = [];

    private static ?ShortcodeTranslationHelper $translationHelper = null;

    public static function setTranslationHelper(ShortcodeTranslationHelper $translationHelper): void
    {
        self::$translationHelper = $translationHelper;
    }

    private static ?DynamicChoicesService $dynamicChoicesService = null;

    /**
     * Set by {@see \IvyForms\Services\Field\DynamicChoicesHooks} while dynamic choices are on.
     */
    public static function setDynamicChoicesService(DynamicChoicesService $dynamicChoicesService): void
    {
        self::$dynamicChoicesService = $dynamicChoicesService;
    }

    /**
     * Global skeleton rules are identical for every form; print them once per request.
     */
    private static bool $skeletonStylesPrinted = false;

    /**
     * Shortcode handler
     *
     * @param mixed[] $atts
     *
     * @return string
     * @throws ValidationException
     */
    public static function shortcodeHandler(array $atts): string
    {
        $population = ShortcodeFieldPopulation::fromShortcodeAtts($atts);
        $atts = shortcode_atts(
            [
                'id'  => '0',
                'show_title' => null,
                'show_description' => null,
            ],
            $atts
        );

        if (empty($atts['id'])) {
            return '';
        }

        $formId = (int)$atts['id'];
        $form = IvyFormsAPI::getForm($formId);

        // Check if the form is published
        if (is_wp_error($form) || !($form->isPublished())) {
            return '';
        }

        // Generate a stable unique identifier for this render
        $counter = $formId . '_' . uniqid();

        // Build overrides array for show_title and show_description
        $overrides = [];
        if ($atts['show_title'] !== null) {
            // Convert string 'true'/'false' or '1'/'0' to boolean
            $overrides['showTitle'] = filter_var($atts['show_title'], FILTER_VALIDATE_BOOLEAN);
        }
        if ($atts['show_description'] !== null) {
            $overrides['showDescription'] = filter_var($atts['show_description'], FILTER_VALIDATE_BOOLEAN);
        }

        self::getFormList($formId, $counter, $overrides, $population);

        self::enqueueScripts();

        // Generate form-specific CSS
        $formCSS = self::generateFormCSS($formId);

        ob_start();

        // Output CSS inline before the form
        if (!empty($formCSS)) {
            $styleId = 'ivyforms-form-styles-' . sanitize_key(
                str_replace('.', '-', $counter)
            );
            echo '<style id="' . esc_attr($styleId) . '">' . "\n" . $formCSS . "\n" . '</style>' . "\n";
        }

        // Skeleton CSS travels with the markup: the enqueued styles load in the footer.
        self::printSkeletonStylesOnce();

        include IVYFORMS_PATH . '/view/frontend/view.php';
        $html = ob_get_contents();
        ob_end_clean();

        return $html;
    }

    /**
     * Shared skeleton rules (not per-form CSS variables) — one copy is enough for
     * every shortcode and editor preview on the request.
     */
    private static function printSkeletonStylesOnce(): void
    {
        if (self::$skeletonStylesPrinted) {
            return;
        }

        self::$skeletonStylesPrinted = true;
        echo '<style class="ivyforms-skeleton-styles">' . InlineStyleHelper::getSkeletonCss() . '</style>' . "\n";
    }

    /**
     * Get form list
     *
     * @param int $formId
     * @param string $counter Unique counter identifier for this render
     * @param array<string, mixed> $overrides Optional overrides for form settings (e.g., showTitle, showDescription)
     * @param array<string, string> $population Shortcode attribute values keyed by field parameter
     *
     * @return void
     */
    public static function getFormList(
        int $formId,
        string $counter,
        array $overrides = [],
        array $population = []
    ): void {
        $form = IvyFormsAPI::getForm($formId);

        $fields = IvyFormsAPI::getFields($form->getId());

        $confirmations = IvyFormsAPI::getConfirmations($form->getId());

        $fieldsMap = self::prepareFieldsMap($fields, $population);

        $confirmationsMap = [];

        foreach ($confirmations as $confirmation) {
            $confirmationsMap[] = is_object($confirmation) && method_exists($confirmation, 'toArray')
                ? $confirmation->toArray()
                : $confirmation;
        }

        $formArr = $form->toArray();
        // Admin-only: the public page has no use for how long entries are kept.
        unset($formArr['privacySettings']);

        // Registration and other integration blobs are admin-only. The public
        // page localizes this array into HTML, so they must not travel with it.
        unset($formArr['integrationSettings']);

        /**
         * Add render-only keys to the public form payload (e.g. an availability status).
         *
         * The result is printed on the public page for every visitor: never add entries,
         * emails, IPs, submission counts or integration secrets. A non-array result is ignored.
         *
         * @param array<string, mixed> $formArr
         * @param \IvyForms\Entity\Form\Form $form
         */
        $publicFormArr = apply_filters('ivyforms/form/public_payload', $formArr, $form);
        /** @var mixed $publicFormArr Callbacks may return anything; only an array replaces the payload. */
        // The page and the public bundle show a form other than in place only through `display`.
        if (is_array($publicFormArr) && !Features::enabled('modal-form')) {
            unset($publicFormArr['display']);
        }

        $payload = [
            'form'    => is_array($publicFormArr) ? $publicFormArr : $formArr,
            'fields'  => $fieldsMap,
            'id'      => $form->getId(),
            'counter' => $counter,
            'nonce'   =>  wp_create_nonce('ivyformsFrontSubmissionNonce_' .  $form->getId()),
            'confirmations' => $confirmationsMap,
        ];
        self::$formList[$counter] = self::$translationHelper instanceof ShortcodeTranslationHelper
            ? self::$translationHelper->localizePublicFormItem($payload, $overrides)
            : ShortcodeTranslationHelper::applyDisplayOverrides($payload, $overrides);
    }

    /**
     * Prepare fields map for a form
     *
     * @param array<int, object> $fields
     * @param array<string, string> $population
     * @return array<int, array<string, mixed>>
     */
    private static function prepareFieldsMap(array $fields, array $population = []): array
    {
        $urlPopulation = UrlFieldPopulation::fromRequest();
        $fieldsMap = [];
        foreach ($fields as $field) {
            $fieldArr = UrlFieldPopulation::apply(
                ShortcodeFieldPopulation::apply(self::withFieldOptions($field->toArray()), $population),
                $urlPopulation
            );

            /**
             * Remove admin-only keys from a field before it is printed on the public page
             * (e.g. quiz correct answers). A non-array result is ignored.
             *
             * @since 1.6.0
             *
             * @param array<string, mixed> $fieldArr
             */
            $publicFieldArr = apply_filters('ivyforms/form/public_field_payload', $fieldArr);
            /** @var mixed $publicFieldArr Callbacks may return anything; only an array replaces the field. */
            $fieldsMap[] = is_array($publicFieldArr) ? $publicFieldArr : $fieldArr;
        }
        return $fieldsMap;
    }

    /**
     * @param array<string, mixed> $fieldArr
     * @return array<string, mixed>
     */
    private static function withFieldOptions(array $fieldArr): array
    {
        $fieldType = isset($fieldArr['type']) ? (string) $fieldArr['type'] : '';
        if ($fieldType === '' || (!FieldHelper::fieldTypeHasOptions($fieldType) && $fieldType !== 'rating')) {
            return $fieldArr;
        }

        $fieldArr['fieldOptions'] = [];
        foreach (IvyFormsAPI::getFieldOptions($fieldArr['id']) as $option) {
            if (is_object($option) && method_exists($option, 'toArray')) {
                $fieldArr['fieldOptions'][] = $option->toArray();
            }
        }

        return self::applyDynamicChoices($fieldArr);
    }

    /**
     * The live post or term list of a dynamic choices field, while dynamic choices are on.
     *
     * @param array<string, mixed> $fieldArr
     * @return array<string, mixed>
     */
    private static function applyDynamicChoices(array $fieldArr): array
    {
        return self::$dynamicChoicesService instanceof DynamicChoicesService
            ? self::$dynamicChoicesService->applyLiveChoices($fieldArr)
            : $fieldArr;
    }

    /**
     * Enqueue the public bundle once per request.
     *
     * Form payloads stay in $formList until footer scripts print, where they are
     * localized a single time. Sitemap, REST, feed, admin, AJAX, and cron skip this.
     */
    public static function enqueueScripts(): void
    {
        ShortcodeFrontendAssets::enqueue();
    }

    /**
     * Block editor preview still needs the bundle inside wp-admin.
     */
    public static function enqueueEditorScripts(): void
    {
        ShortcodeFrontendAssets::enqueueForEditor();
    }

    /**
     * Generate CSS for a specific form
     *
     * @param int $formId
     * @return string
     */
    private static function generateFormCSS(int $formId): string
    {
        foreach (self::$formList as $formData) {
            if ($formData['id'] === $formId) {
                $formPayload = $formData['form'] ?? null;
                if (!is_array($formPayload)) {
                    return '';
                }

                $styleSettings = $formPayload['styleSettings'] ?? null;

                if (!empty($styleSettings) && is_array($styleSettings)) {
                    return FormStyleService::generateFormCSS(
                        $formId,
                        $styleSettings,
                        isset($formPayload['formType']) ? (string)$formPayload['formType'] : null
                    );
                }
            }
        }

        return '';
    }

    /**
     * Enqueue CAPTCHA scripts (reCAPTCHA, Turnstile, etc.) if configured
     *
     * @param string $scriptId
     */
    public static function enqueueRecaptchaScript(string $scriptId): void
    {
        // Delegate captcha discovery/enqueue to ShortcodeHelper while keeping BC wrapper here
        $securityService = ShortcodeHelper::getSecurityService();
        $formFields = ShortcodeHelper::getAllFormFields(self::$formList);

        $securityConfig = $securityService->getFrontendSecurityConfig($formFields);

        if ($securityConfig['captcha']['enabled'] ?? false) {
            if (isset($securityConfig['captcha']['recaptcha'])) {
                ShortcodeHelper::enqueueGoogleRecaptchaScript($securityConfig['captcha']);
            }
            if (isset($securityConfig['captcha']['turnstile'])) {
                ShortcodeHelper::enqueueTurnstileScript($securityConfig['captcha']);
            }
            if (isset($securityConfig['captcha']['hcaptcha'])) {
                ShortcodeHelper::enqueueHCaptchaScript($securityConfig['captcha']);
            }
        }

        wp_localize_script(
            $scriptId,
            'wpIvyRecaptchaConfig',
            $securityConfig['captcha'] ?? []
        );

        wp_localize_script(
            $scriptId,
            'wpIvyTurnstileConfig',
            $securityConfig['captcha'] ?? []
        );

        wp_localize_script(
            $scriptId,
            'wpIvyHCaptchaConfig',
            $securityConfig['captcha'] ?? []
        );
    }

    /**
     * Backwards-compatible wrapper for script attribute filter
     *
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    public static function addScriptAttribute(array $attributes): array
    {
        return ShortcodeHelper::addScriptAttribute($attributes);
    }
}
