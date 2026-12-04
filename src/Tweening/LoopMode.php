<?php

declare(strict_types=1);

namespace Lenga\Engine\Tweening;

/**
 * How a looping tween plays each pass after the first. Pass one to
 * {@see TweenOptions::loop()}.
 */
enum LoopMode: string
{
    /** Every pass starts again from the start value, so the value jumps back between passes. */
    case Restart = 'Restart';
    /**
     * Passes alternate direction: start to end, then end back to start.
     * The way back plays the curve in reverse, like rewinding the first pass.
     * Use it for pulses, bobbing and breathing highlights.
     */
    case PingPong = 'PingPong';
    /**
     * Every pass continues from where the last one ended and moves by the same
     * amount again, so a value keeps climbing. Use it for steady rotation or
     * for an object that advances step by step.
     */
    case Incremental = 'Incremental';
}
