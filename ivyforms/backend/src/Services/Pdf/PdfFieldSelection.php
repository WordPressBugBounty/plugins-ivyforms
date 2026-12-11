<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

/**
 * Which fields a document prints and in what order.
 */
final class PdfFieldSelection
{
    /**
     * Fields listed in the document's order come first, in that order; fields it does not
     * list (added to the form later) follow in form order. Ids in the order that no longer
     * exist are ignored. Excluded fields are dropped, and empty ones unless the document
     * shows them.
     *
     * @param PdfRenderField[] $fields In form order
     * @return PdfRenderField[]
     */
    public static function apply(array $fields, PdfDocumentConfig $config): array
    {
        $excluded = array_flip($config->getExcludedFieldIds());
        $byId     = [];
        foreach ($fields as $field) {
            if (isset($excluded[$field->getId()])) {
                continue;
            }

            if ($field->isEmpty() && !$config->isShowEmptyFields()) {
                continue;
            }

            $byId[$field->getId()] = $field;
        }

        $ordered = [];
        foreach ($config->getFieldOrder() as $fieldId) {
            if (isset($byId[$fieldId])) {
                $ordered[] = $byId[$fieldId];
                unset($byId[$fieldId]);
            }
        }

        return array_merge($ordered, array_values($byId));
    }
}
