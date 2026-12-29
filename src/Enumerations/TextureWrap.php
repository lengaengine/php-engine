<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/**
 * What a texture samples past its edges, where texture coordinates leave
 * 0 to 1 and where smooth filtering blends the edge texels.
 */
enum TextureWrap: string
{
    /** The pattern repeats: the right edge blends with the left. */
    case Repeat = 'Repeat';

    /** The edge texels continue: each edge blends only with itself. */
    case Clamp = 'Clamp';

    /** The pattern repeats mirrored at each edge. */
    case Mirror = 'Mirror';
}
