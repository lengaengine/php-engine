<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * How many cascades a directional light splits its shadow into along the
 * camera's view.
 *
 * Use it with {@see \Lenga\Engine\Core\DirectionalLight::$shadowCascadeCount}.
 */
enum ShadowCascadeCount: int
{
    /** One shadow map covers the whole Shadow Distance. Costs the least. */
    case One = 1;

    /** Two cascades: a sharp one near the camera and one for the rest. */
    case Two = 2;

    /** Four cascades, sharp near the camera and wide in the distance. A web build draws two. */
    case Four = 4;
}
