<?php

declare(strict_types=1);

namespace Lenga\Engine\Tweening;

use Lenga\Engine\Core\WaitForTween;
use Lenga\Engine\Internal\Bindings;
use Lenga\Engine\Internal\TweenDispatcher;

/**
 * Controls and inspects one tween or sequence.
 *
 * Every {@see Tween} method and {@see TweenSequence::play()} returns a handle.
 * Keep it when gameplay may need to pause, speed up, cancel, finish or wait
 * for the tween; ignore it for fire-and-forget effects. A common pattern
 * cancels the previous tween before starting the next one:
 *
 * ```php
 * $this->currentMove?->cancel();
 * $this->currentMove = Tween::moveTo($this->transform, $target, 0.18);
 * ```
 *
 * {@see TweenOptions::replace()} does the same for every tween on a value.
 *
 * A tween is cancelled automatically when its object is destroyed. When a
 * tween could not be created, for example because the UI element does not
 * have the requested property, Lenga logs a warning and the handle refers to
 * no tween: {@see TweenHandle::$exists} is false and {@see TweenHandle::$state} is null.
 */
final class TweenHandle
{
    /**
     * The tween's ID. Two handles with the same ID control the same tween.
     * The ID is 0 when the tween could not be created.
     */
    public readonly int $id;

    /**
     * Where the tween is in its life: waiting, playing, paused, completed or
     * cancelled. Null when the tween could not be created.
     */
    public ?TweenState $state {
        get {
            if (!$this->isTracked()) {
                return $this->outcome;
            }
            $state = Bindings::tweenState($this->id);
            return $state !== null ? TweenState::from($state) : $this->outcome;
        }
    }

    /** Whether the tween reached its end. False while it waits, plays or is paused, and after it was cancelled. */
    public bool $isComplete {
        get => $this->state === TweenState::Completed;
    }

    /** Whether the tween is waiting out its delay or moving. False when paused, completed or cancelled. */
    public bool $isPlaying {
        get => $this->state === TweenState::Pending || $this->state === TweenState::Playing;
    }

    /** Whether the handle refers to a tween. False only when the tween could not be created. */
    public bool $exists {
        get => $this->id !== 0;
    }

    /**
     * The speed of this tween's clock: 1 is normal speed, 2 twice as fast,
     * 0.5 half speed and 0 holds it still. It multiplies the scaled or unscaled
     * time the tween follows. Values below 0 are treated as 0.
     */
    public float $timeScale {
        get => ($this->isTracked() ? Bindings::tweenGetTimeScale($this->id) : null) ?? $this->lastTimeScale;
        set {
            $this->lastTimeScale = max(0.0, $value);
            if ($this->isTracked()) {
                Bindings::tweenSetTimeScale($this->id, $this->lastTimeScale);
            }
        }
    }

    private ?TweenState $outcome = null;

    private float $lastTimeScale = 1.0;

    /**
     * @internal
     * @param int $id The tween ID.
     */
    public function __construct(int $id)
    {
        $this->id = $id;
        TweenDispatcher::track($this);
    }

    /**
     * Records how the tween ended once the engine stops tracking it.
     *
     * @internal
     */
    public function release(TweenState $outcome): void
    {
        $this->outcome = $outcome;
    }

    /**
     * Whether the engine still tracks the tween. A released tween has ended,
     * and its handle answers from the outcome it recorded.
     */
    private function isTracked(): bool
    {
        return $this->id !== 0 && $this->outcome === null;
    }

    /**
     * Pauses the tween where it is until {@see TweenHandle::resume()} is called.
     *
     * This affects only this tween. Game pause stops every tween that uses scaled time.
     *
     * @return bool True when the tween was paused; false when it is already paused, has ended, belongs to a sequence, or does not exist.
     */
    public function pause(): bool
    {
        return $this->isTracked() && Bindings::tweenPause($this->id);
    }

    /**
     * Continues a tween paused with {@see TweenHandle::pause()}.
     *
     * @return bool True when the tween was paused and is now playing again; false otherwise.
     */
    public function resume(): bool
    {
        return $this->isTracked() && Bindings::tweenResume($this->id);
    }

    /**
     * Stops the tween and leaves the value where it is.
     *
     * The tween's {@see TweenOptions::onKill()} callback runs; a cancelled tween never completes.
     *
     * @return bool True when the tween was running; false when it has ended, belongs to a sequence, or does not exist.
     */
    public function cancel(): bool
    {
        return $this->isTracked() && Bindings::tweenCancel($this->id);
    }

    /**
     * Moves the tween straight to its end value and completes it.
     *
     * A tween that loops forever finishes the play it is in. The tween's
     * {@see TweenOptions::onComplete()} callback runs. Use it to skip an
     * animation, for example when the player presses a button during a
     * results screen.
     *
     * @return bool True when the tween was running; false when it has ended, belongs to a sequence, or does not exist.
     */
    public function complete(): bool
    {
        return $this->isTracked() && Bindings::tweenComplete($this->id);
    }

    /**
     * Returns a yield instruction that pauses a coroutine until the tween stops playing.
     *
     * The coroutine continues when the tween completes, is cancelled, is paused
     * or does not exist, so it never waits forever. Check
     * {@see TweenHandle::$isComplete} afterwards to tell a finished tween from
     * an interrupted one.
     *
     * ```php
     * yield $move->wait();
     * if ($move->isComplete) {
     *     $this->onArrived();
     * }
     * ```
     */
    public function wait(): WaitForTween
    {
        return new WaitForTween($this);
    }

    /**
     * Returns the ID of the tween this handle controls.
     *
     * @deprecated Read {@see TweenHandle::$id}.
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Returns whether the tween reached its end value.
     *
     * @deprecated Read {@see TweenHandle::$isComplete}.
     */
    public function isComplete(): bool
    {
        return $this->isComplete;
    }

    /**
     * Returns whether the tween is waiting out its delay or moving.
     *
     * @deprecated Read {@see TweenHandle::$isPlaying}.
     */
    public function isPlaying(): bool
    {
        return $this->isPlaying;
    }

    /**
     * Returns whether the handle refers to a tween.
     *
     * @deprecated Read {@see TweenHandle::$exists}.
     */
    public function exists(): bool
    {
        return $this->exists;
    }
}
