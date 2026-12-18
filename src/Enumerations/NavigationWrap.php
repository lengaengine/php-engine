<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * What keyboard and gamepad navigation does on a {@see \Lenga\Engine\UI\Canvas} when the player presses a
 * direction and no element lies that way.
 *
 * Set it for a whole canvas with {@see \Lenga\Engine\UI\Canvas::$navigationWrap}. A Button can choose its own
 * with {@see \Lenga\Engine\UI\Button::$navigationWrap}.
 */
enum NavigationWrap: string
{
    /**
     * Moves the selection to the far end. Pressing Down on the last button of a list selects the first, and
     * pressing Up on the first selects the last. Up and Down stay in the same column, and Left and Right in the
     * same row, when it holds other elements. This is the default.
     */
    case Wrap = 'Wrap';

    /** Keeps the selection where it is, so the player stops at the end of a list. */
    case Stop = 'Stop';
}
