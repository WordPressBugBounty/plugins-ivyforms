<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf\Engine;

use RuntimeException;

/**
 * The PDF could not be produced (the library failed, or its working folders are not writable).
 */
class PdfEngineException extends RuntimeException
{
}
