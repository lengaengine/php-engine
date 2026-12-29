<?php

declare(strict_types=1);

namespace Lenga\Engine\Rendering;

use Lenga\Engine\Core\Color;
use Lenga\Engine\Enumerations\FogMode;

/** A snapshot of the active scene's fog. Use {@see Fog::update()} to change it. */
final readonly class FogSettings
{
    /**
     * @param bool $enabled Whether the scene draws fog.
     * @param FogMode $mode The distance curve.
     * @param Color $color The fog color.
     * @param float $density How quickly exponential fog thickens.
     * @param float $start Linear fog's start distance beyond the camera's near plane.
     * @param float $end Distance beyond the near plane where linear fog fully covers the surface.
     * @param float $height The world-space Y threshold for height fog.
     * @param float $heightDensity Positive thickens below the threshold, negative above it, and zero disables height fog.
     * @param float $skyAffect How much the fog color covers the skybox, from zero to one.
     */
    public function __construct(
        public bool $enabled,
        public FogMode $mode,
        public Color $color,
        public float $density,
        public float $start,
        public float $end,
        public float $height,
        public float $heightDensity,
        public float $skyAffect,
    ) {
    }
}
