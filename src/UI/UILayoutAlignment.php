<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

/** Aligns a child or a row of children within the available layout space. */
enum UILayoutAlignment: string
{
    case Start = 'Start';
    case Center = 'Center';
    case End = 'End';
}
