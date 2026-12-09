<?php

declare(strict_types=1);

namespace Lenga\Engine\Rendering;

use Lenga\Engine\Core\NativeEngine;
use Lenga\Engine\Enumerations\ColorSpace;
use Lenga\Engine\Exceptions\LengaRuntimeUnavailableException;

/**
 * Reads the project's rendering settings as the running game uses them.
 *
 * The values are the ones set in Project Settings > Player > Rendering. When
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
