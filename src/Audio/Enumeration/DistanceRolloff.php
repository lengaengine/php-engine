<?php

declare(strict_types=1);

namespace Lenga\Engine\Audio\Enumeration;

/** How a placed sound fades between its near and far distances. */
enum DistanceRolloff: string
{
    /** Fade evenly with distance. */
    case Linear = 'Linear';

    /** Fade faster near the source and taper to silence at the far distance. */
    case Inverse = 'Inverse';
}
