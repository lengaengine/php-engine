<?php

declare(strict_types=1);

namespace Lenga\Engine\Internal;

/** Argument types passed to methods bound to UI events. */
enum UiEventArgument: string
{
    case None = 'none';
    case Text = 'string';
    case Number = 'float';
    case Flag = 'bool';
}
