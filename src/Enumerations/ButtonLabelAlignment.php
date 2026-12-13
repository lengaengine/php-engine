<?php

declare(strict_types=1);

namespace Lenga\Engine\Enumerations;

/** Where a Button places its label within its horizontal padding. */
enum ButtonLabelAlignment: string
{
    case Left = 'left';
    case Center = 'center';
    case Right = 'right';
}
