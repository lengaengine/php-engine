<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/** How the game wants the mouse to behave. */
enum CursorLockMode: int
{
    /** Show the pointer and let it move freely, for example over a menu. */
    case NONE = 0;

    /** Hide the pointer and allow continuous movement without a screen edge. */
    case LOCKED = 1;
}
