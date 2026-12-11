<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Pdf\Templates\StandardTemplate;

/**
 * The PDF templates available on this site: Standard, plus what add-ons register.
 */
class PdfTemplateRegistry
{
    /** @var array<string, PdfTemplateInterface>|null */
    private ?array $templates = null;

    /**
     * @return array<string, PdfTemplateInterface> By slug, Standard first
     */
    public function all(): array
    {
        if ($this->templates !== null) {
            return $this->templates;
        }

        $standard = new StandardTemplate();

        /**
         * Filters the list of PDF templates.
         *
         * Arguments:
         * - PdfTemplateInterface[] $templates The registered templates. Append to it.
         */
        $registered = apply_filters('ivyforms/pdf/register_templates', [$standard]);

        // Standard is the fallback for every unknown slug, so it cannot be removed or replaced.
        $this->templates = [$standard->slug() => $standard];
        foreach (is_array($registered) ? $registered : [] as $template) {
            if ($template instanceof PdfTemplateInterface && !isset($this->templates[$template->slug()])) {
                $this->templates[$template->slug()] = $template;
            }
        }

        return $this->templates;
    }

    /**
     * The template with this slug, or Standard when there is none (the add-on that
     * registered it is inactive).
     */
    public function get(string $slug): PdfTemplateInterface
    {
        $templates = $this->all();

        return $templates[$slug] ?? $templates[PdfDocumentConfig::DEFAULT_TEMPLATE];
    }
}
