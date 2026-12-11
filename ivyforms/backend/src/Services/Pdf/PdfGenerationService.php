<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Common\Exceptions\NotFoundException;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Pdf\Engine\PdfEngineException;
use IvyForms\Services\Pdf\Engine\PdfEngineInterface;
use IvyForms\Services\Pdf\Engine\PdfEngineOptions;
use IvyForms\Services\Translations\BackendStrings;

/**
 * The one way to make a PDF of an entry. The entry download, and through add-ons the
 * signed link, the notification attachment and the preview, all go through here, so a
 * document looks the same wherever it comes from. Nothing is stored: each call renders.
 */
class PdfGenerationService
{
    private EntryService $entryService;

    private PdfRenderContextBuilder $contextBuilder;

    private PdfTemplateRegistry $templateRegistry;

    private PdfEngineInterface $engine;

    private PdfFilenameResolver $filenameResolver;

    private PdfSettingsService $settingsService;

    public function __construct(
        EntryService $entryService,
        PdfRenderContextBuilder $contextBuilder,
        PdfTemplateRegistry $templateRegistry,
        PdfEngineInterface $engine,
        PdfFilenameResolver $filenameResolver,
        PdfSettingsService $settingsService
    ) {
        $this->entryService     = $entryService;
        $this->contextBuilder   = $contextBuilder;
        $this->templateRegistry = $templateRegistry;
        $this->engine           = $engine;
        $this->filenameResolver = $filenameResolver;
        $this->settingsService  = $settingsService;
    }

    /**
     * The document as HTML, as it is handed to the PDF engine.
     *
     * @param PdfDocumentConfig|null $config Null uses the entry's own document (see documentConfig())
     *
     * @throws NotFoundException When the entry or its form does not exist
     */
    public function renderHtml(int $entryId, ?PdfDocumentConfig $config = null): string
    {
        $config = $config ?? $this->documentConfig($entryId);

        return $this->html($this->context($entryId, $config), $config);
    }

    /**
     * @param PdfDocumentConfig|null $config Null uses the entry's own document (see documentConfig())
     *
     * @throws NotFoundException  When the entry or its form does not exist
     * @throws PdfEngineException When the document cannot be rendered
     */
    public function generate(int $entryId, ?PdfDocumentConfig $config = null): PdfResult
    {
        $config = $config ?? $this->documentConfig($entryId);

        /**
         * Fires before a PDF is generated.
         *
         * @param int               $entryId
         * @param PdfDocumentConfig $config
         */
        do_action('ivyforms/pdf/before_generate', $entryId, $config);

        // A long entry with images needs more than a front-end request gets by default.
        wp_raise_memory_limit('admin');

        $result = $this->result($this->context($entryId, $config), $config, $entryId);

        /**
         * Fires after a PDF was generated.
         *
         * @param int               $entryId
         * @param PdfDocumentConfig $config
         * @param int               $bytes   Size of the document
         */
        do_action('ivyforms/pdf/after_generate', $entryId, $config, $result->getSize());

        return $result;
    }

    /**
     * The document of a form with made-up values as HTML, for a preview of a form without entries.
     *
     * @throws NotFoundException When the form does not exist
     */
    public function renderSampleHtml(int $formId, PdfDocumentConfig $config): string
    {
        return $this->html($this->sampleContext($formId, $config), $config);
    }

    /**
     * The same sample document as a PDF. It is not the PDF of an entry, so the
     * before_generate and after_generate actions do not fire.
     *
     * @throws NotFoundException  When the form does not exist
     * @throws PdfEngineException When the document cannot be rendered
     */
    public function generateSample(int $formId, PdfDocumentConfig $config): PdfResult
    {
        wp_raise_memory_limit('admin');

        return $this->result($this->sampleContext($formId, $config), $config, 0);
    }

    /**
     * Writes the document into $directory under its own file name (an email attachment
     * needs a real file). The caller owns the folder and deletes the file.
     *
     * @return string The path of the written file
     *
     * @throws NotFoundException  When the entry or its form does not exist
     * @throws PdfEngineException When the document cannot be rendered or written
     */
    public function generateToFile(int $entryId, string $directory, ?PdfDocumentConfig $config = null): string
    {
        $result = $this->generate($entryId, $config);
        $path   = untrailingslashit($directory) . '/' . $result->getFilename();

        if (!wp_mkdir_p($directory) || file_put_contents($path, $result->getBytes(), LOCK_EX) === false) {
            throw new PdfEngineException(sprintf('The PDF could not be written to %s.', $directory));
        }

        return $path;
    }

    /**
     * The document of an entry: Lite's default, unless an add-on stores one for the form.
     *
     * @throws NotFoundException When the entry does not exist
     */
    public function documentConfig(int $entryId): PdfDocumentConfig
    {
        $defaults = PdfDocumentConfig::defaults();
        $formId   = (int) $this->entryService->getEntryManager()->getEntry($entryId)->getFormId();

        /**
         * Filters the document configuration used for an entry's PDF.
         *
         * Arguments:
         * - PdfDocumentConfig $config Lite's default document
         * - int $formId Form the entry belongs to
         * - int $entryId
         */
        $config = apply_filters('ivyforms/pdf/document_config', $defaults, $formId, $entryId);

        return $config instanceof PdfDocumentConfig ? $config : $defaults;
    }

    /**
     * @throws NotFoundException
     */
    private function context(int $entryId, PdfDocumentConfig $config): PdfRenderContext
    {
        $template = $this->templateRegistry->get($config->getTemplateSlug());

        return $this->filteredContext(
            $this->contextBuilder->build($entryId, $config, $template->defaultAppearance()),
            $config
        );
    }

    private function filteredContext(PdfRenderContext $context, PdfDocumentConfig $config): PdfRenderContext
    {
        /**
         * Filters the data a PDF template draws.
         *
         * Arguments:
         * - PdfRenderContext $context Immutable; return a copy from its with*() methods
         * - PdfDocumentConfig $config
         */
        $filtered = apply_filters('ivyforms/pdf/render_context', $context, $config);

        return $filtered instanceof PdfRenderContext ? $filtered : $context;
    }

    /**
     * @throws NotFoundException
     */
    private function sampleContext(int $formId, PdfDocumentConfig $config): PdfRenderContext
    {
        $template = $this->templateRegistry->get($config->getTemplateSlug());

        return $this->filteredContext(
            $this->contextBuilder->buildSample($formId, $config, $template->defaultAppearance()),
            $config
        );
    }

    /**
     * @throws PdfEngineException
     */
    private function result(PdfRenderContext $context, PdfDocumentConfig $config, int $entryId): PdfResult
    {
        return new PdfResult(
            $this->engine->render($this->html($context, $config), $this->engineOptions($context, $config)),
            $this->filename($entryId, $context, $config)
        );
    }

    private function html(PdfRenderContext $context, PdfDocumentConfig $config): string
    {
        $template = $this->templateRegistry->get($config->getTemplateSlug());
        $html     = $template->render($context);

        /**
         * Filters the HTML of a PDF before it is rendered. The result is trusted as it is:
         * escape what you add.
         *
         * Arguments:
         * - string $html
         * - PdfRenderContext $context
         */
        $filtered = apply_filters('ivyforms/pdf/html', $html, $context);

        return is_string($filtered) && $filtered !== '' ? $filtered : $html;
    }

    private function engineOptions(PdfRenderContext $context, PdfDocumentConfig $config): PdfEngineOptions
    {
        $appearance = $context->getAppearance();
        $pageNumber = sprintf(BackendStrings::getPdfStrings()['pdf_page_of'], '{page}', '{pages}');

        $options = (new PdfEngineOptions(
            (string) $appearance['paperSize'],
            (string) $appearance['orientation'],
            PdfSettingsService::fontFamilyName((string) $appearance['fontFamily'])
        ))->withPageNumbers($pageNumber, $appearance['direction'] === 'rtl' ? 'left' : 'right');

        /**
         * Filters the page setup of a PDF.
         *
         * Arguments:
         * - PdfEngineOptions $options Immutable; return a copy from its with*() methods
         * - PdfDocumentConfig $config
         */
        $filtered = apply_filters('ivyforms/pdf/engine_options', $options, $config);

        return $filtered instanceof PdfEngineOptions ? $filtered : $options;
    }

    private function filename(int $entryId, PdfRenderContext $context, PdfDocumentConfig $config): string
    {
        $filename = $this->filenameResolver->resolve(
            $this->settingsService->resolveFilenamePattern($config),
            $context->getPlaceholders(),
            $entryId
        );

        /**
         * Filters the file name of a PDF. The result is sanitized again and always ends in .pdf.
         *
         * Arguments:
         * - string $filename
         * - int $entryId
         * - PdfDocumentConfig $config
         */
        $filtered = apply_filters('ivyforms/pdf/filename', $filename, $entryId, $config);
        if (!is_string($filtered) || $filtered === $filename) {
            return $filename;
        }

        return $this->filenameResolver->resolve($filtered, $context->getPlaceholders(), $entryId);
    }
}
