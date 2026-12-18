<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * How a LineRenderer2D's texture runs along the line.
 */
enum LineTextureMode: string
{
    /**
     * The texture is drawn once from the first point to the last, stretched
     * to the line's length. The texture does not repeat, so an offset moves
     * it off the line's ends.
     */
    case Stretch = 'Stretch';

    /**
     * The texture repeats along the line. Each repeat is as long as the
     * line's widest width times the texture's width divided by its height,
     * so the texture keeps its proportions however long the line is.
     */
    case Tile = 'Tile';
}
