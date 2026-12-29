<?php

declare(strict_types=1);

namespace Lenga\Engine\Audio\Enumeration;

/**
 * Controls whether an {@see \Lenga\Engine\Audio\AudioSource} follows gameplay pause.
 *
 * Assign {@see AudioPauseGroup::Gameplay} to sounds that should pause when gameplay
 * pauses. Leave {@see AudioPauseGroup::IgnoreGameplayPause} for music, UI feedback,
 * and sounds that should continue playing across gameplay pause.
 */
enum AudioPauseGroup: string
{
    /** Keeps playing when gameplay is paused. */
    case IgnoreGameplayPause = 'IgnoreGameplayPause';

    /** Pauses and resumes with gameplay pause. */
    case Gameplay = 'Gameplay';
}
