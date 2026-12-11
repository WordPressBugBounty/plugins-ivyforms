<?php if (!defined('ABSPATH')) exit; // Exit if accessed directly

use IvyForms\Services\Shortcode\ShortcodeService;
use IvyForms\Services\Shortcode\Skeleton\FormSkeletonRenderer;

/** @var int $counter */
$form = ShortcodeService::$formList[$counter];
$formId = $form['id'] ?? 0;
$customCssClass = '';
if (!empty($form['form']['styleSettings']['customCssClass'])) {
    $customCssClass = ' ' . esc_attr($form['form']['styleSettings']['customCssClass']);
}
?>

<div id="ivyforms-app-<?php echo esc_attr($counter) ?>"
     class="ivyforms ivyforms-frontend ivyforms-form-<?php echo esc_attr($formId) ?> ivyforms-form-wrapper-<?php echo esc_attr($formId) ?><?php echo $customCssClass ?>"
     data-counter="<?php echo esc_attr($counter) ?>"
     data-post-id="<?php echo esc_attr(get_the_ID()); ?>"
>
    <form-render id="ivyforms-form-<?php echo esc_attr($counter) ?>"></form-render>
</div>
<?php
// Reserves the exact space of the form until FormRender mounts and removes it. A form that an
// add-on shows other than inline (form.display, e.g. a modal) takes no space on the page.
$displayType = $form['form']['display']['type'] ?? 'inline';
if (!is_string($displayType) || $displayType === 'inline') {
    echo FormSkeletonRenderer::render($form, (string) $counter);
}
