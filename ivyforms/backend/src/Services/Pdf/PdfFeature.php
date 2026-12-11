<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Common\Features\Features;

/**
 * Release switch for the PDF generator (IVY-1572).
 *
 * While it is off, no PDF route is registered, the entry screens offer no PDF action and
 * nothing is written under uploads/ivyforms/pdf.
 */
final class PdfFeature
{
    public const FLAG = 'pdf-generator';

    public static function isEnabled(): bool
    {
        return Features::enabled(self::FLAG);
    }
}
