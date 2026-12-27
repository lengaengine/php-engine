<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/** The controls to show in prompts for the player's most recent input. */
enum InputDeviceFamily: string
{
    /** Keyboard keys and mouse buttons. */
    case KEYBOARD_MOUSE = 'KeyboardMouse';

    /** A touch screen. */
    case TOUCH = 'Touch';

    /** A controller whose button layout is unknown. */
    case GAMEPAD = 'Gamepad';

    /** Xbox button layout. */
    case XBOX = 'Xbox';

    /** PlayStation button layout. */
    case PLAYSTATION = 'PlayStation';

    /** Nintendo Switch button layout. */
    case SWITCH = 'Switch';
}
