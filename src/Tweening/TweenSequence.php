<?php

declare(strict_types=1);

namespace Lenga\Engine\Tweening;

use Closure;
use Lenga\Engine\Internal\Bindings;
use Lenga\Engine\Internal\TweenDispatcher;
use LogicException;

/**
 * A timeline of tweens, pauses and calls that plays as one tween.
 *
 * Get one from {@see Tween::sequence()}, add steps, then call
 * {@see TweenSequence::play()}. {@see TweenSequence::then()} starts a step when
 * the steps before it end; {@see TweenSequence::with()} starts a step together
 * with the step added just before it. The handle that play() returns pauses,
 * speeds up, cancels, finishes and waits for the whole sequence, and its
 * options can loop it, ease its timeline and run callbacks.
 *
 * ```php
 * // Pop the medal in, spin and grow it together, then count the score.
 * Tween::sequence()
 *     ->then(Tween::scaleTo($medal, Vector3::one(), 0.3, TweenOptions::make()->ease(EasingFunction::EaseOutBack), from: Vector3::zero()))
 *     ->with(Tween::rotateLocalTo($medal, new Vector3(0.0, 360.0, 0.0), 0.3, TweenOptions::make()->relative()))
 *     ->wait(0.2)
 *     ->then(Tween::uiTextNumberTo($this->scoreText, $score, 1.0))
 *     ->call(fn () => $this->showContinue())
 *     ->play();
 * ```
 *
 * A tween joins a sequence before it starts: create it and add it in the same
 * frame. Each tween keeps its own delay, easing and loops inside the sequence,
 * and reads its start value when the sequence reaches it. A tween that loops
 * forever cannot join a sequence. Steps are controlled by their sequence:
 * pausing or cancelling a step's own handle does nothing.
 */
final class TweenSequence
{
    private readonly int $id;

    private bool $played = false;

    /**
     * @internal Use {@see Tween::sequence()}.
     */
    public function __construct()
    {
        $this->id = Bindings::tweenSequenceCreate();
    }

    /**
     * Adds a tween that starts when every step added so far has ended.
     *
     * @param TweenHandle $tween A tween created this frame that has not joined a sequence.
     * @throws LogicException When the tween cannot join: it already started, belongs to a sequence, loops forever, is speed based, or the sequence is playing.
     */
    public function then(TweenHandle $tween): self
    {
        return $this->append($tween, false);
    }

    /**
     * Adds a tween that starts together with the step added just before it.
     *
     * @param TweenHandle $tween A tween created this frame that has not joined a sequence.
     * @throws LogicException When the tween cannot join: it already started, belongs to a sequence, loops forever, is speed based, or the sequence is playing.
     */
    public function with(TweenHandle $tween): self
    {
        return $this->append($tween, true);
    }

    /**
     * Adds a pause after every step added so far.
     *
     * @param float $seconds Length of the pause. Values below 0 are treated as 0.
     * @throws LogicException When the sequence is already playing.
     */
    public function wait(float $seconds): self
    {
        if ($this->played || !Bindings::tweenSequenceAppendInterval($this->id, $seconds)) {
            throw new LogicException('A sequence takes no more steps once it plays.');
        }

        return $this;
    }

    /**
     * Adds a function that runs when the sequence reaches this point, after every step added so far.
     *
     * A function created inside a {@see \Lenga\Engine\Core\Behaviour} stops
     * being called when that behaviour is destroyed.
     *
     * @param Closure(): void $callback The code to run.
     * @throws LogicException When the sequence is already playing.
     */
    public function call(Closure $callback): self
    {
        $step = $this->played ? null : Bindings::tweenSequenceAppendCallback($this->id);
        if ($step === null) {
            throw new LogicException('A sequence takes no more steps once it plays.');
        }
        TweenDispatcher::registerStep($this->id, $step, $callback);

        return $this;
    }

    /**
     * Starts the sequence and returns the handle that controls it.
     *
     * The options apply to the whole timeline: its delay, the time it follows,
     * its loops (a sequence that loops forever plays until you stop it) and
     * its callbacks. An easing curve changes how fast the timeline itself moves.
     *
     * @param TweenOptions|null $options Delay, easing, loops and callbacks for the whole sequence. Null uses {@see TweenOptions::make()}.
     * @throws LogicException When the sequence is already playing, or the options are speed based: a sequence has no distance to travel.
     */
    public function play(?TweenOptions $options = null): TweenHandle
    {
        if ($this->played) {
            throw new LogicException('A sequence plays once. Build a new sequence to play the steps again.');
        }
        $options ??= TweenOptions::make();
        if ($options->speedBased) {
            throw new LogicException('A sequence has no distance to travel, so it cannot be speed based.');
        }
        $this->played = true;
        $id = Bindings::tweenSequencePlay($this->id, TweenDispatcher::playbackSettings($options)) ? $this->id : 0;
        TweenDispatcher::register($id, $options);

        return new TweenHandle($id);
    }

    public function __destruct()
    {
        // A sequence nobody played holds tweens that would never run.
        if (!$this->played && $this->id !== 0) {
            Bindings::tweenCancel($this->id);
        }
    }

    private function append(TweenHandle $tween, bool $join): self
    {
        if ($this->played || !Bindings::tweenSequenceAppend($this->id, $tween->id, $join)) {
            throw new LogicException(
                'A tween joins a sequence before it starts, joins one sequence once, plays a set number of times and is not speed based; '
                . 'a sequence takes no more steps once it plays.',
            );
        }

        return $this;
    }
}
