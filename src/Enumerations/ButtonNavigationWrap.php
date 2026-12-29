<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * What keyboard and gamepad navigation does when a {@see \Lenga\Engine\UI\Button} is selected, the player
 * presses a direction and no element lies that way.
 *
 * Set it with {@see \Lenga\Engine\UI\Button::$navigationWrap}.
 */
enum ButtonNavigationWrap: string
{
    /** Does what the button's canvas does, as set by {@see \Lenga\Engine\UI\Canvas::$navigationWrap}. This is the default. */
    case Inherit = 'Inherit';

    /** Moves the selection to the far end of the column or row, whatever the canvas does. */
    case Wrap = 'Wrap';

    /** Keeps the selection on this button, whatever the canvas does. */
    case Stop = 'Stop';
}
