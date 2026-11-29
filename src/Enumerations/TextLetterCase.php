<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * How a UI Text shows the case of its letters. The text itself is kept as
 * written.
 */
enum TextLetterCase: string
{
    /** Letters are shown as written. */
    case AsWritten = 'AsWritten';

    /** Letters are shown in upper case. */
    case Uppercase = 'Uppercase';

    /** Letters are shown in lower case. */
    case Lowercase = 'Lowercase';
}
