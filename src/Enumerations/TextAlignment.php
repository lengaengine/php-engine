<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * Where a UI Text places each line across its rect.
 */
enum TextAlignment: string
{
    /** Each line starts at the left edge. */
    case Left = 'left';

    /** Each line is centred. */
    case Center = 'center';

    /** Each line ends at the right edge. */
    case Right = 'right';

    /**
     * Each line but the last is spread across the rect by widening its
     * spaces; the last line starts at the left edge. A line cut by
     * {@see TextOverflow::Ellipsis} or {@see TextOverflow::Truncate} is drawn
     * from the left edge.
     */
    case Justify = 'justify';
}
