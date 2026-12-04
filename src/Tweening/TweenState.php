<?php

declare(strict_types=1);

namespace Lenga\Engine\Tweening;

/**
 * Where a tween is in its life. Read it from {@see TweenHandle::$state}.
 */
enum TweenState: string
{
    /** Created and waiting: for its delay to pass, for the next frame, or, in a sequence, for its turn. */
    case Pending = 'Pending';
    /** Moving its value. */
    case Playing = 'Playing';
    /** Stopped by {@see TweenHandle::pause()} until {@see TweenHandle::resume()} is called. */
    case Paused = 'Paused';
    /** Reached the end of its last pass, or was finished early with {@see TweenHandle::complete()}. */
    case Completed = 'Completed';
    /** Stopped before its end: cancelled, replaced by another tween, or its target was destroyed. */
    case Cancelled = 'Cancelled';
}
