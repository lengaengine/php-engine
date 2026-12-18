<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * Where a UI Text places its block of lines up and down its rect.
 *
 * The block is measured from the top of its first line to the bottom of its
 * last line's descender, with the font the text is drawn with at the size the
 * canvas draws it. A block taller than the rect is not cut or squeezed: it
 * runs past the rect's edges.
 */
enum TextVerticalAlignment: string
{
    /** The first line starts at the top of the rect. Extra lines run down past the bottom. */
    case Top = 'top';

    /** The block is centred between the top and bottom of the rect. A taller block runs past both. */
    case Middle = 'middle';

    /** The last line ends at the bottom of the rect. Extra lines run up past the top. */
    case Bottom = 'bottom';
}
