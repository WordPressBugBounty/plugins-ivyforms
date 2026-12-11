<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Entity\Entry\Entry;
use IvyForms\Services\Field\FieldService;
use IvyForms\Services\Placeholder\PlaceholderService;
use IvyForms\Services\Placeholder\StoredEntryGeneralData;

/**
 * Collects what the {{…}} tags of a document resolve to for a stored entry.
 */
class PdfPlaceholderDataBuilder
{
    private FieldService $fieldService;

    private StoredEntryGeneralData $storedEntryGeneralData;

    public function __construct(FieldService $fieldService, StoredEntryGeneralData $storedEntryGeneralData)
    {
        $this->fieldService           = $fieldService;
        $this->storedEntryGeneralData = $storedEntryGeneralData;
    }

    /**
     * @param array<int, mixed> $storedValues The entry's value per field id
     */
    public function forEntry(Entry $entry, string $formName, array $storedValues): PdfPlaceholderData
    {
        $formId     = $entry->getFormId();
        $formFields = $this->fieldService->getAllFields($formId) ?? [];

        // The general data has no form tags; a file name needs the form, so a document adds them.
        $generalData = array_merge(
            $this->storedEntryGeneralData->build($entry),
            ['form_id' => $formId, 'form_name' => $formName]
        );

        /** This filter is documented in backend/src/Services/Placeholder/PlaceholderService.php */
        $filteredGeneralData = apply_filters(
            'ivyforms/placeholder/general_data',
            $generalData,
            $formId,
            $entry->getId(),
            $storedValues
        );

        // Field ids are the keys, as in a submission; PHP keeps numeric keys as integers either way.
        /** @var array<string, string> $submittedValues */
        $submittedValues = $storedValues;

        return new PdfPlaceholderData(
            PlaceholderService::buildFieldData($formFields, $submittedValues),
            is_array($filteredGeneralData) ? $filteredGeneralData : $generalData,
            PlaceholderService::buildFieldLabels($formFields)
        );
    }

    /**
     * For a sample document: the form and site tags resolve, field tags are removed.
     */
    public function forSample(int $formId, string $formName, string $date): PdfPlaceholderData
    {
        return new PdfPlaceholderData(
            [],
            [
                'site_url'   => get_bloginfo('url'),
                'site_title' => get_bloginfo('name'),
                'date'       => $date,
                'entry_id'   => 0,
                'form_id'    => $formId,
                'form_name'  => $formName,
            ],
            []
        );
    }
}
