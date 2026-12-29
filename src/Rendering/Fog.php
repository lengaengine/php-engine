<?php

declare(strict_types=1);

namespace Lenga\Engine\Rendering;

use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\NativeEngine;
use Lenga\Engine\Enumerations\FogMode;

/** Reads and changes the active 3D scene's fog while the game runs. */
final class Fog
{
    /** Returns the current fog, or null when no scene runs. */
    public static function getSettings(): ?FogSettings
    {
        $settings = NativeEngine::call('fog_get_settings');
        if (!\is_array($settings)) {
            return null;
        }

        return new FogSettings(
            $settings['enabled'],
            FogMode::from($settings['mode']),
            Color::fromRGBAArray($settings['color']),
            $settings['density'],
            $settings['start'],
            $settings['end'],
            $settings['height'],
            $settings['heightDensity'],
            $settings['skyAffect'],
        );
    }

    /**
     * Changes only the values you supply. Changes last until the scene ends
     * and do not write to the scene file.
     *
     * @param bool|null $enabled Whether to draw fog.
     * @param FogMode|null $mode The distance curve.
     * @param Color|null $color The fog color.
     * @param float|null $density How quickly exponential fog thickens.
     * @param float|null $start Distance beyond the near plane where linear fog starts.
     * @param float|null $end Distance beyond the near plane where linear fog is full.
     * @param float|null $height World-space Y threshold for height fog.
     * @param float|null $heightDensity Positive fogs below the threshold, negative above, zero disables height fog.
     * @param float|null $skyAffect Amount of fog color over the skybox, from zero to one.
     * @return bool Whether a running scene accepted the change.
     */
    public static function update(
        ?bool $enabled = null,
        ?FogMode $mode = null,
        ?Color $color = null,
        ?float $density = null,
        ?float $start = null,
        ?float $end = null,
        ?float $height = null,
        ?float $heightDensity = null,
        ?float $skyAffect = null,
    ): bool {
        $changes = \array_filter([
            'enabled' => $enabled,
            'mode' => $mode?->value,
            'color' => $color?->toRGBA(),
            'density' => $density,
            'start' => $start,
            'end' => $end,
            'height' => $height,
            'heightDensity' => $heightDensity,
            'skyAffect' => $skyAffect,
        ], static fn (mixed $value): bool => $value !== null);

        return $changes !== [] && NativeEngine::call('fog_set_settings', $changes);
    }
}
