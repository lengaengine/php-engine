<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * What a UI Text does with a line wider than its rect.
 *
 * Each line of the text, as split at line breaks, is treated on its own.
 */
enum TextOverflow: string
{
    /** The line is drawn in full, past the right edge of the rect. */
    case Overflow = 'Overflow';

    /**
     * The line is cut at the last whole character that fits with an
     * ellipsis after it, and the ellipsis is drawn: "…", or "..." when the
     * font has no "…" character.
     */
    case Ellipsis = 'Ellipsis';

    /** The line is cut at the last whole character that fits, with no mark. */
    case Truncate = 'Truncate';
}
