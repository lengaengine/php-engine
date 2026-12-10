<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * What a SpriteRenderer's image samples past its edges.
 */
enum SpriteWrap: string
{
    /**
     * A Simple sprite clamps, so its edges blend only with themselves. A
     * Tiled sprite repeats, so each tile's edge blends with the next tile.
     */
    case ByDrawMode = 'By Draw Mode';

    /** The edge texels continue: each edge blends only with itself. */
    case Clamp = 'Clamp';

    /** The pattern repeats: the right edge blends with the left. */
    case Repeat = 'Repeat';
}
