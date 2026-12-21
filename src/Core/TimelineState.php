<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

/** Playback status of a TimelineDirector. */
enum TimelineState: string
{
    case Stopped = 'Stopped';
    case Playing = 'Playing';
    case Paused = 'Paused';
    case Completed = 'Completed';
}
