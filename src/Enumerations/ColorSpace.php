<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * How lights and transparent objects mix in a project's scenes: the Color Space
 * of Project Settings > Player > Rendering.
 *
 * Read it with {@see \Lenga\Engine\Rendering\RenderingSettings::getColorSpace()}.
 */
enum ColorSpace: string
{
    /** Mixes the color values you pick on screen. Blends between dark and bright colors look darker. */
    case Gamma = 'Gamma';

    /** Mixes by light intensity. New projects use it. */
    case Linear = 'Linear';
}
