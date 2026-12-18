<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * How an {@see \Lenga\Engine\UI\Image} fits its sprite into its rectangle.
 *
 * Set it with {@see \Lenga\Engine\UI\Image::$scaleMode}. Each mode decides what happens when the sprite and the
 * rectangle have different shapes, such as a wide picture in a tall rectangle.
 */
enum ImageScaleMode: string
{
    /**
     * Fills the whole rectangle with the whole sprite. The sprite takes the rectangle's shape, so a sprite of a
     * different shape looks squashed or stretched. This is the default mode.
     *
     * Use it for sprites made to be stretched, such as plain panels and bars, or when the rectangle already has
     * the sprite's shape.
     */
    case Stretch = 'Stretch';

    /**
     * Shows the whole sprite at its own shape, as large as fits inside the rectangle, centred. Where the shapes
     * differ, the rectangle shows empty space above and below the sprite, or to its left and right.
     *
     * Use it for icons, logos and pictures that must be seen whole and never distorted.
     */
    case Fit = 'Fit';

    /**
     * Covers the whole rectangle with the sprite at its own shape, centred. Where the shapes differ, the sprite's
     * top and bottom edges, or its left and right edges, are cut off. Nothing is drawn outside the rectangle.
     *
     * Use it for full-screen backgrounds, such as a title screen picture, so the screen is always filled without
     * distortion on any window shape.
     */
    case Cover = 'Cover';
}
