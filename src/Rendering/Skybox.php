<?php

declare(strict_types=1);

namespace Lenga\Engine\Rendering;

use Lenga\Engine\Core\NativeEngine;

/**
 * Changes the active scene's skybox while the game runs.
 *
 * Use it for lighting moments such as dusk falling over a level, a flash of
 * lightning, or a sky that dims while a cutscene plays. Changes last until
 * the scene ends and never change the scene file or the skybox asset.
 *
 * ```php
 * // Darken the sky for the storm, then restore the authored sky afterwards.
 * Skybox::setExposure(0.4);
 * // ...
 * Skybox::clearExposure();
 * ```
 *
 * To change the exposure smoothly, use {@see \Lenga\Engine\Tweening\Tween::skyboxExposureTo()}.
 */
final class Skybox
{
    /**
     * Returns the skybox's exposure: the value set with
     * {@see Skybox::setExposure()}, or else the exposure saved on the skybox asset.
     *
     * @return float|null The exposure, or null when no scene is running or its skybox could not be loaded.
     */
    public static function getExposure(): ?float
    {
        return NativeEngine::call('skybox_get_exposure');
    }

    /**
     * Sets how bright the skybox is drawn. 1 shows the skybox as authored,
     * values below 1 darken it and values above 1 brighten it.
     *
     * @param float $exposure The new exposure. Values below 0 are treated as 0.
     * @return bool Whether a running scene took the value. Returns false for a value that is not a finite number.
     */
    public static function setExposure(float $exposure): bool
    {
        return NativeEngine::call('skybox_set_exposure', $exposure);
    }

    /**
     * Returns the skybox to the exposure saved on its asset.
     *
     * @return bool Whether there was a running scene to change.
     */
    public static function clearExposure(): bool
    {
        return NativeEngine::call('skybox_clear_exposure');
    }
}
