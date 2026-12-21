<?php

declare(strict_types=1);

namespace Lenga\Engine\Audio\Enumeration;

/** Determines which coordinates place a sound relative to the listener. */
enum SpatialMode: string
{
    /** Use the mixer alone, as for music and menus. */
    case NonPositional = 'NonPositional';

    /** Use the XY plane and ignore depth. */
    case Planar = 'Planar';

    /** Use all three axes. */
    case World = 'World';
}
