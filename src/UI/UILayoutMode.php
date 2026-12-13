<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

/** How a Layout Group positions its immediate children. */
enum UILayoutMode: string
{
    case None = 'None';
    case Horizontal = 'Horizontal';
    case Vertical = 'Vertical';
    case Grid = 'Grid';
}
