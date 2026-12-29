<?php

declare(strict_types=1);

namespace Lenga\Engine\Rendering;

use Lenga\Engine\Core\NativeEngine;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Enumerations\ColorSpace;
use Lenga\Engine\Enumerations\ShadowCascadeCount;
use Lenga\Engine\Exceptions\LengaRuntimeUnavailableException;

/**
 * Reads the project's rendering settings as the running game uses them.
 *
 * The values are the ones set in Project Settings > Player > Rendering and
 * Shadows. When
 * a setting has its own value for the platform the game runs on, that value
 * is returned: a Web build reads the Web value, a desktop build the Desktop
 * value or its own system's. Use {@see \Lenga\Engine\Core\Application::getPlatform()}
 * to tell which platform that is.
 *
 * The settings are read when the game starts and cannot be changed while it runs.
 * All members are static; there is no RenderingSettings instance.
 */
final class RenderingSettings
{
    private function __construct()
    {
        // static-only utility class
    }

    /**
     * Returns the colour space scenes are lit and blended in.
     *
     * @throws LengaRuntimeUnavailableException When no game is running.
     */
    public static function getColorSpace(): ColorSpace
    {
        return ColorSpace::from(self::values()['colorSpace']);
    }

    /**
     * Returns the size of the directional light's shadow map, in texels on a
     * side: 256, 512, 1024, 2048, 4096 or 8192. One cascade uses the whole
     * map; two or four cascades each use a quarter of it.
     *
     * @throws LengaRuntimeUnavailableException When no game is running.
     */
    public static function getShadowResolution(): int
    {
        return (int) self::shadows()['resolution'];
    }

    /**
     * Returns how many cascades the directional light's shadow is split into
     * along the camera's view.
     *
     * @throws LengaRuntimeUnavailableException When no game is running.
     */
    public static function getShadowCascadeCount(): ShadowCascadeCount
    {
        return ShadowCascadeCount::from((int) self::shadows()['cascadeCount']);
    }

    /**
     * Returns how far from the camera the second cascade begins when there are
     * two, in metres.
     *
     * @throws LengaRuntimeUnavailableException When no game is running.
     */
    public static function getShadowCascade2Split(): float
    {
        return (float) self::shadows()['cascade2Split'];
    }

    /**
     * Returns how far from the camera each cascade after the first begins when
     * there are four, in metres: `x` for the second cascade, `y` for the third
     * and `z` for the fourth. A cascade that would begin past a light's Shadow
     * Distance is not drawn for that light.
     *
     * @throws LengaRuntimeUnavailableException When no game is running.
     */
    public static function getShadowCascadeSplits(): Vector3
    {
        $splits = self::shadows()['cascadeSplits'];

        return new Vector3((float) $splits['x'], (float) $splits['y'], (float) $splits['z']);
    }

    /**
     * Returns the fraction at the far end of each cascade over which it
     * blends into the next one. The last cascade fades out over the same
     * fraction before the light's Shadow Distance.
     *
     * @throws LengaRuntimeUnavailableException When no game is running.
     */
    public static function getShadowCascadeBlend(): float
    {
        return (float) self::shadows()['cascadeBlend'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function shadows(): array
    {
        return self::values()['shadows'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function values(): array
    {
        $values = NativeEngine::call('rendering_get_settings');
        if (!is_array($values)) {
            throw new LengaRuntimeUnavailableException('No Lenga game is active. Read the rendering settings while the game is running.');
        }

        return $values;
    }
}
