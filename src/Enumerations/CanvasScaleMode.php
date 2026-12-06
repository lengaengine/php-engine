<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * How a {@see \Lenga\Engine\UI\Canvas} fits its layout to the screen.
 *
 * Set it with {@see \Lenga\Engine\UI\Canvas::$scaleMode}.
 */
enum CanvasScaleMode: string
{
    /**
     * Keeps elements the same size on every screen. The canvas is as large as the screen, so a larger
     * screen shows more space around the elements. {@see \Lenga\Engine\UI\Canvas::$scaleFactor} makes
     * every element larger or smaller.
     */
    case ConstantPixelSize = 'ConstantPixelSize';

    /**
     * Lays elements out at {@see \Lenga\Engine\UI\Canvas::$referenceResolution} and scales the whole
     * layout to fit the screen. This is the default mode.
     */
    case ScaleWithScreenSize = 'ScaleWithScreenSize';
}
