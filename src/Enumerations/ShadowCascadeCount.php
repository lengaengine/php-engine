<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * How many cascades the directional light's shadow is split into along the
 * camera's view.
 *
 * {@see \Lenga\Engine\Rendering\RenderingSettings::getShadowCascadeCount()} returns it.
 */
enum ShadowCascadeCount: int
{
    /** One shadow map covers the whole Shadow Distance. Costs the least. */
    case One = 1;

    /** Two cascades: a sharp one near the camera and one for the rest. */
    case Two = 2;

    /** Four cascades, sharp near the camera and wide in the distance. */
    case Four = 4;
}
