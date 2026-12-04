<?php

declare(strict_types=1);

namespace Lenga\Engine\Tweening;

/**
 * The curve a tween follows from its start value to its end value.
 *
 * Every curve starts exactly on the start value and ends exactly on the end
 * value. "In" curves start slowly and speed up, "Out" curves start quickly and
 * settle, and "InOut" curves do both. Pass one to {@see TweenOptions::ease()}.
 *
 * The smooth curves, from gentlest to strongest: Sine, Quad, Cubic, Quart,
 * Quint, then Expo. Circ moves like a quarter circle: it stays nearly still at
 * one end and moves fast at the other.
 *
 * The lively curves leave the range between the start and end values on the
 * way:
 * - Back pulls back a little before it moves (In) or overshoots its end by
 *   about 10% and settles (Out). Use `EaseOutBack` to make a panel, button or
 *   pickup "pop" into place.
 * - Elastic springs past the value several times, like an object on a spring.
 *   Use `EaseOutElastic` for a playful wobble.
 * - Bounce lands on the end value and bounces back toward it a few times,
 *   like a dropped ball. It never passes the end value.
 *
 * Because Back and Elastic pass their end values, a tween using them briefly
 * sets values beyond its target, for example a scale above 1 or a counter
 * above its final number. Values with a fixed range, such as colour
 * channels, a slider's value or an audio volume, stop at the edge of their
 * range.
 *
 * Good starting choices: `EaseOutQuad` for quick feedback that settles,
 * `EaseOutCubic` for snappy UI movement, `EaseOutBack` for elements that pop
 * in, and `EaseInOutSine` for calm, decorative motion.
 */
enum EasingFunction: string
{
    /** Moves at a constant speed from start to end. */
    case Linear = 'Linear';

    /** Starts slowly and speeds up, following a quadratic curve. */
    case EaseInQuad = 'EaseInQuad';
    /** Starts quickly and slows down at the end, following a quadratic curve. */
    case EaseOutQuad = 'EaseOutQuad';
    /** Starts and ends slowly with the fastest motion in the middle, following a quadratic curve. */
    case EaseInOutQuad = 'EaseInOutQuad';

    /** Starts slowly and speeds up, following a cubic curve. */
    case EaseInCubic = 'EaseInCubic';
    /** Starts quickly and slows down at the end, following a cubic curve. */
    case EaseOutCubic = 'EaseOutCubic';
    /** Starts and ends slowly with the fastest motion in the middle, following a cubic curve. */
    case EaseInOutCubic = 'EaseInOutCubic';

    /** Starts slowly and speeds up, following a sine curve. */
    case EaseInSine = 'EaseInSine';
    /** Starts quickly and slows down at the end, following a sine curve. */
    case EaseOutSine = 'EaseOutSine';
    /** Starts and ends slowly with the fastest motion in the middle, following a sine curve. */
    case EaseInOutSine = 'EaseInOutSine';

    /** Starts slowly and speeds up sharply, following a fourth-power curve. */
    case EaseInQuart = 'EaseInQuart';
    /** Starts fast and settles gently, following a fourth-power curve. */
    case EaseOutQuart = 'EaseOutQuart';
    /** Starts and ends slowly with a fast middle, following a fourth-power curve. */
    case EaseInOutQuart = 'EaseInOutQuart';

    /** Starts very slowly and speeds up sharply, following a fifth-power curve. */
    case EaseInQuint = 'EaseInQuint';
    /** Starts very fast and settles gently, following a fifth-power curve. */
    case EaseOutQuint = 'EaseOutQuint';
    /** Starts and ends very slowly with a fast middle, following a fifth-power curve. */
    case EaseInOutQuint = 'EaseInOutQuint';

    /** Barely moves at first, then rushes to the end, following an exponential curve. */
    case EaseInExpo = 'EaseInExpo';
    /** Rushes away from the start, then creeps into the end, following an exponential curve. */
    case EaseOutExpo = 'EaseOutExpo';
    /** Creeps out of the start, rushes through the middle and creeps into the end, following an exponential curve. */
    case EaseInOutExpo = 'EaseInOutExpo';

    /** Stays near the start, then moves fast at the end, following a quarter circle. */
    case EaseInCirc = 'EaseInCirc';
    /** Moves fast at the start, then stays near the end, following a quarter circle. */
    case EaseOutCirc = 'EaseOutCirc';
    /** Moves slowly at both ends and fast in the middle, following two quarter circles. */
    case EaseInOutCirc = 'EaseInOutCirc';

    /** Pulls back about 10% past the start value, then moves to the end. */
    case EaseInBack = 'EaseInBack';
    /** Overshoots the end value by about 10%, then settles back onto it. Good for elements that pop into place. */
    case EaseOutBack = 'EaseOutBack';
    /** Pulls back past the start, then overshoots the end and settles. */
    case EaseInOutBack = 'EaseInOutBack';

    /** Winds up with a growing wobble around the start value, then snaps to the end. */
    case EaseInElastic = 'EaseInElastic';
    /** Springs past the end value and wobbles back and forth until it settles on it. */
    case EaseOutElastic = 'EaseOutElastic';
    /** Wobbles away from the start, then springs past the end and settles. */
    case EaseInOutElastic = 'EaseInOutElastic';

    /** Bounces a few times near the start value with growing height, then moves to the end. */
    case EaseInBounce = 'EaseInBounce';
    /** Falls onto the end value and bounces back toward it a few times, like a dropped ball. */
    case EaseOutBounce = 'EaseOutBounce';
    /** Bounces away from the start and onto the end. */
    case EaseInOutBounce = 'EaseInOutBounce';
}
