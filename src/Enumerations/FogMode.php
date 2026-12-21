<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/** How quickly distance fog covers geometry in a 3D scene. */
enum FogMode: string
{
    /** A constant increase from the start distance to the end distance. */
    case Linear = 'Linear';

    /** Fog thickens with distance at the configured density. */
    case Exponential = 'Exponential';

    /** Clearer close to the camera, with a faster increase farther away. */
    case ExponentialSquared = 'ExponentialSquared';
}
