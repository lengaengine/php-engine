<?php

declare(strict_types=1);

namespace Lenga\Engine\Tweening;

use Closure;

/**
 * Settings for how a tween plays: delay, easing, clock, loops, callbacks and
 * what happens to other tweens on the same value.
 *
 * Start from {@see TweenOptions::make()} and chain the settings you need. Each
 * method returns a new copy, so one options value can be reused for several tweens.
 *
 * ```php
 * Tween::moveLocalTo(
 *     $this->transform,
 *     new Vector3(0.0, 0.35, 0.0),
 *     0.25,
 *     TweenOptions::make()
 *         ->relative()
 *         ->ease(EasingFunction::EaseOutBack)
 *         ->onComplete(fn () => $this->land()),
 * );
 * ```
 */
final class TweenOptions
{
    /**
     * Creates options with the given settings. {@see TweenOptions::make()} with the chained methods reads more clearly in most scripts.
     *
     * @param float $delay Seconds to wait before the tween starts moving.
     * @param EasingFunction $easingFunction The curve the tween follows.
     * @param bool $useUnscaledTime Whether the tween runs in real time, ignoring game pause and time scale.
     * @param bool $relative Whether the tween's target is an offset added to the start value instead of an exact end value.
     * @param int $loops How many times the tween plays. -1 plays until the tween is stopped.
     * @param LoopMode $loopMode How each play after the first starts.
     * @param bool $replace Whether the tween stops other tweens on the same value when it starts.
     * @param Closure|null $onComplete Runs when the tween reaches its end.
     * @param Closure|null $onLoopComplete Runs each time the tween finishes a play and starts another.
     * @param Closure|null $onUpdate Runs on every frame the tween moves its value.
     * @param Closure|null $onKill Runs when the tween stops before its end.
     * @param string $group The group the tween belongs to, or an empty string for none.
     * @param bool $speedBased Whether the duration is a speed in units per second instead of seconds.
     */
    public function __construct(
        public float $delay = 0.0,
        public EasingFunction $easingFunction = EasingFunction::Linear,
        public bool $useUnscaledTime = false,
        public bool $relative = false,
        public int $loops = 1,
        public LoopMode $loopMode = LoopMode::Restart,
        public bool $replace = false,
        public ?Closure $onComplete = null,
        public ?Closure $onLoopComplete = null,
        public ?Closure $onUpdate = null,
        public ?Closure $onKill = null,
        public string $group = '',
        public bool $speedBased = false,
    ) {
    }

    /**
     * Returns options with the defaults: no delay, {@see EasingFunction::Linear}, scaled time,
     * an exact target, one play and no callbacks.
     */
    public static function make(): self
    {
        return new self();
    }

    /**
     * Returns a copy that waits before the tween starts moving.
     *
     * The tween reads its start value when the delay ends, so a delayed tween
     * starts from wherever the value is at that moment. A tween given a
     * `from:` value shows that value during the delay. The delay counts in
     * scaled or unscaled time to match {@see TweenOptions::unscaled()}.
     *
     * @param float $delay Delay in seconds. Values below 0 are treated as 0.
     */
    public function delay(float $delay): self
    {
        $clone = clone $this;
        $clone->delay = max(0.0, $delay);
        return $clone;
    }

    /**
     * Returns a copy that uses the given easing curve.
     *
     * @param EasingFunction $easingFunction The curve the tween follows from start to end.
     */
    public function ease(EasingFunction $easingFunction): self
    {
        $clone = clone $this;
        $clone->easingFunction = $easingFunction;
        return $clone;
    }

    /**
     * Returns a copy that runs in real time, so the tween keeps moving while the game is paused or slowed.
     *
     * By default tweens use scaled game time and stop when the game is paused
     * or the time scale is 0. Use unscaled time for pause menus, selection
     * highlights and loading indicators.
     *
     * @param bool $useUnscaledTime True for real time, false for scaled game time.
     */
    public function unscaled(bool $useUnscaledTime = true): self
    {
        $clone = clone $this;
        $clone->useUnscaledTime = $useUnscaledTime;
        return $clone;
    }

    /**
     * Returns a copy that treats the tween's target as an offset from the start value.
     *
     * With relative motion, `Tween::moveLocalTo($transform, new Vector3(0.0, 1.5, 0.0), 0.3, ...)`
     * moves the object 1.5 units up from wherever it is when the tween starts.
     *
     * @param bool $relative True to add the target to the start value, false to use it as the exact end value.
     */
    public function relative(bool $relative = true): self
    {
        $clone = clone $this;
        $clone->relative = $relative;
        return $clone;
    }

    /**
     * Returns a copy that plays the tween more than once.
     *
     * Use it for idle motion such as a bobbing pickup or a pulsing button. A
     * tween that loops forever plays until you cancel or complete it.
     *
     * ```php
     * // Bob up and down until the pickup is collected.
     * $this->bob = Tween::moveLocalTo(
     *     $this->transform,
     *     new Vector3(0.0, 0.2, 0.0),
     *     0.6,
     *     TweenOptions::make()->relative()->ease(EasingFunction::EaseInOutSine)->loop(-1, LoopMode::PingPong),
     * );
     * ```
     *
     * @param int $count How many times the tween plays in all. -1 plays until the tween is stopped; 0 is treated as 1.
     * @param LoopMode $mode How each play after the first starts.
     */
    public function loop(int $count = -1, LoopMode $mode = LoopMode::Restart): self
    {
        $clone = clone $this;
        $clone->loops = $count === 0 ? 1 : max(-1, $count);
        $clone->loopMode = $mode;
        return $clone;
    }

    /**
     * Returns a copy that stops other tweens writing the same value when this tween starts.
     *
     * Without it, two tweens on the same value both run and the newer one wins
     * on each frame. Replace suits values that follow the latest input, such as
     * a camera target or a hovered button's scale. A stopped tween runs its
     * {@see TweenOptions::onKill()} callback.
     *
     * @param bool $replace True to stop the other tweens, false to let them run.
     */
    public function replace(bool $replace = true): self
    {
        $clone = clone $this;
        $clone->replace = $replace;
        return $clone;
    }

    /**
     * Returns a copy that runs a callback when the tween reaches its end.
     *
     * A tween that is cancelled, or whose object is destroyed, does not complete;
     * see {@see TweenOptions::onKill()}. A callback created inside a
     * {@see \Lenga\Engine\Core\Behaviour} stops being called when that behaviour
     * is destroyed.
     *
     * @param Closure(): void $callback The code to run.
     */
    public function onComplete(Closure $callback): self
    {
        $clone = clone $this;
        $clone->onComplete = $callback;
        return $clone;
    }

    /**
     * Returns a copy that runs a callback each time a looping tween finishes one play and starts the next.
     *
     * @param Closure(): void $callback The code to run.
     */
    public function onLoopComplete(Closure $callback): self
    {
        $clone = clone $this;
        $clone->onLoopComplete = $callback;
        return $clone;
    }

    /**
     * Returns a copy that runs a callback on every frame the tween moves its value.
     *
     * Callbacks run after every tween has moved and before `update()` runs.
     *
     * @param Closure(): void $callback The code to run.
     */
    public function onUpdate(Closure $callback): self
    {
        $clone = clone $this;
        $clone->onUpdate = $callback;
        return $clone;
    }

    /**
     * Returns a copy that runs a callback when the tween stops before its end.
     *
     * A tween stops early when it is cancelled, replaced by another tween, or
     * its object is destroyed.
     *
     * @param Closure(): void $callback The code to run.
     */
    public function onKill(Closure $callback): self
    {
        $clone = clone $this;
        $clone->onKill = $callback;
        return $clone;
    }

    /**
     * Returns a copy that puts the tween in a named group.
     *
     * Pause, resume, cancel or finish every tween of a group at once with
     * {@see Tween::pauseGroup()}, {@see Tween::resumeGroup()},
     * {@see Tween::cancelGroup()} and {@see Tween::completeGroup()}. Use groups
     * for effects that belong together, such as every tween of a menu or of
     * one level's decorations.
     *
     * ```php
     * $menuTweens = TweenOptions::make()->unscaled()->group('pause-menu');
     * Tween::uiMoveTo($this->panel, Vector2::zero(), 0.3, $menuTweens);
     * Tween::uiColorTo($this->backdrop, ['r' => 0, 'g' => 0, 'b' => 0, 'a' => 180], 0.3, $menuTweens);
     *
     * // Later, when the menu closes:
     * Tween::cancelGroup('pause-menu');
     * ```
     *
     * A tween inside a sequence follows its sequence: give the group to the
     * options of {@see TweenSequence::play()} instead.
     *
     * @param string $group The group's name. An empty string removes the tween from any group.
     */
    public function group(string $group): self
    {
        $clone = clone $this;
        $clone->group = $group;
        return $clone;
    }

    /**
     * Returns a copy that reads the tween's duration as a speed.
     *
     * The tween then moves at a steady number of units per second, whatever
     * the distance: world units for positions, degrees for rotations, canvas
     * pixels for UI positions, and the value's own units for numbers. The time
     * it takes is worked out when the tween starts, from its start and end
     * values. Use it for objects that should always travel at the same speed,
     * such as a lift between floors at different heights.
     *
     * ```php
     * // Travel at 4 units per second to the next floor.
     * Tween::moveTo($this->transform, $floorPosition, 4.0, TweenOptions::make()->speedBased());
     * ```
     *
     * Punch and shake tweens have no distance to travel, so they cannot be
     * speed based. A speed-based tween cannot join a sequence, because the
     * sequence places its steps before they start.
     *
     * @param bool $speedBased True to read the duration as units per second.
     */
    public function speedBased(bool $speedBased = true): self
    {
        $clone = clone $this;
        $clone->speedBased = $speedBased;
        return $clone;
    }
}
