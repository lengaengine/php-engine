<?php

declare(strict_types=1);

namespace Lenga\Engine\Internal;

use Closure;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Tweening\TweenHandle;
use Lenga\Engine\Tweening\TweenOptions;
use Lenga\Engine\Tweening\TweenState;
use ReflectionFunction;
use Throwable;
use WeakReference;

/**
 * Holds the callbacks of running tweens and runs them when the engine reports
 * what its tweens did during a frame.
 *
 * The engine calls {@see TweenDispatcher::dispatch()} once per frame, after
 * every tween has moved and before Start, FixedUpdate and Update run, with the
 * events in the order the tweens produced them. A callback whose closure was
 * created inside a {@see Behaviour} belongs to that behaviour: it is dropped
 * when the behaviour is destroyed, so it never runs on a destroyed behaviour.
 *
 * @internal
 */
final class TweenDispatcher
{
    /** The tween moved its value this frame. */
    public const int EVENT_UPDATE = 1;
    /** The tween finished a pass and starts another. */
    public const int EVENT_LOOP_COMPLETE = 2;
    /** The tween reached the end of its last pass. */
    public const int EVENT_COMPLETE = 4;
    /** The tween stopped before its end. */
    public const int EVENT_KILL = 8;
    /** A sequence reached one of its call() steps. */
    public const int EVENT_CALL = 16;
    /** The engine stopped tracking the tween; its callbacks can go. */
    public const int EVENT_RELEASE = 32;

    /** @var array<int, array<int, Closure>> Callbacks by tween ID, then by event. */
    private static array $callbacks = [];

    /** @var array<int, array{0: Closure, 1: string}> valueTo setters and the type they take, by tween ID. */
    private static array $setters = [];

    /** @var array<int, array<int, Closure>> Sequence call() steps, by sequence ID then step. */
    private static array $steps = [];

    /** @var array<int, array<int, true>> Tween IDs by the object ID of the behaviour that owns callbacks on them. */
    private static array $byOwner = [];

    /** @var array<int, WeakReference<TweenHandle>> The handle of each tween the engine still tracks, by tween ID. */
    private static array $handles = [];

    private function __construct()
    {
    }

    /**
     * The events the engine has to report for these options and setter.
     */
    public static function eventMask(TweenOptions $options, ?Closure $setter = null): int
    {
        $mask = 0;
        if ($options->onUpdate !== null || $setter !== null) {
            $mask |= self::EVENT_UPDATE;
        }
        if ($options->onLoopComplete !== null) {
            $mask |= self::EVENT_LOOP_COMPLETE;
        }
        if ($options->onComplete !== null) {
            $mask |= self::EVENT_COMPLETE;
        }
        if ($options->onKill !== null) {
            $mask |= self::EVENT_KILL;
        }

        return $mask;
    }

    /**
     * The delay, easing, clock, loops and events the engine reads for these options.
     *
     * @return array{delay: float, easing: string, unscaled: bool, loops: int, loopMode: string, events: int, group: string, speedBased: bool}
     */
    public static function playbackSettings(TweenOptions $options, ?Closure $setter = null): array
    {
        return [
            'delay' => $options->delay,
            'easing' => $options->easingFunction->value,
            'unscaled' => $options->useUnscaledTime,
            'loops' => $options->loops,
            'loopMode' => $options->loopMode->value,
            'events' => self::eventMask($options, $setter),
            'group' => $options->group,
            'speedBased' => $options->speedBased,
        ];
    }

    /**
     * Holds the callbacks of a tween the engine has created.
     *
     * @param string $valueType What the setter takes: `float`, `Vector2`, `Vector3` or `Color`.
     */
    public static function register(
        int $tweenId,
        TweenOptions $options,
        ?Closure $setter = null,
        string $valueType = 'float',
    ): void {
        if ($tweenId === 0) {
            return;
        }

        $callbacks = array_filter([
            self::EVENT_UPDATE => $options->onUpdate,
            self::EVENT_LOOP_COMPLETE => $options->onLoopComplete,
            self::EVENT_COMPLETE => $options->onComplete,
            self::EVENT_KILL => $options->onKill,
        ]);
        if ($callbacks !== []) {
            self::$callbacks[$tweenId] = $callbacks;
        }
        if ($setter !== null) {
            self::$setters[$tweenId] = [$setter, $valueType];
        }

        foreach ([...array_values($callbacks), $setter] as $closure) {
            $owner = $closure !== null ? self::ownerOf($closure) : null;
            if ($owner !== null) {
                self::$byOwner[spl_object_id($owner)][$tweenId] = true;
            }
        }
    }

    /**
     * Follows a handle so it learns how its tween ended. The handle is held
     * weakly: a script that drops it does not keep it alive.
     */
    public static function track(TweenHandle $handle): void
    {
        if ($handle->id !== 0) {
            self::$handles[$handle->id] = WeakReference::create($handle);
        }
    }

    /**
     * Holds the closure of a sequence's call() step.
     */
    public static function registerStep(int $sequenceId, int $step, Closure $callback): void
    {
        self::$steps[$sequenceId][$step] = $callback;
        $owner = self::ownerOf($callback);
        if ($owner !== null) {
            self::$byOwner[spl_object_id($owner)][$sequenceId] = true;
        }
    }

    /**
     * Runs the callbacks for one frame of tween events.
     *
     * @param list<array{0: int, 1: int, 2: list<float>, 3: int, 4: string}> $events Tween ID, event, the
     *     tween's value for an update, the step for a sequence call, and how a released tween ended.
     */
    public static function dispatch(array $events): void
    {
        foreach ($events as [$tweenId, $event, $values, $step, $outcome]) {
            if ($event === self::EVENT_RELEASE) {
                (self::$handles[$tweenId] ?? null)?->get()?->release(TweenState::from($outcome));
                self::forget($tweenId);
                continue;
            }
            if ($event === self::EVENT_CALL) {
                self::run(self::$steps[$tweenId][$step] ?? null, [], 'Tween sequence call()');
                continue;
            }

            if ($event === self::EVENT_UPDATE && isset(self::$setters[$tweenId])) {
                [$setter, $valueType] = self::$setters[$tweenId];
                self::run($setter, [self::toValue($values, $valueType)], 'Tween::valueTo() setter');
            }

            $name = match ($event) {
                self::EVENT_UPDATE => 'onUpdate',
                self::EVENT_LOOP_COMPLETE => 'onLoopComplete',
                self::EVENT_COMPLETE => 'onComplete',
                default => 'onKill',
            };
            self::run(self::$callbacks[$tweenId][$event] ?? null, [], "Tween {$name} callback");
        }
    }

    /**
     * Drops every callback a destroyed behaviour owns and cancels the value
     * tweens that only existed to feed its setters.
     */
    public static function releaseOwner(Behaviour $owner): void
    {
        $ownerId = spl_object_id($owner);
        $tweenIds = self::$byOwner[$ownerId] ?? [];
        unset(self::$byOwner[$ownerId]);

        foreach (array_keys($tweenIds) as $tweenId) {
            foreach (self::$callbacks[$tweenId] ?? [] as $event => $closure) {
                if (self::ownerOf($closure) === $owner) {
                    unset(self::$callbacks[$tweenId][$event]);
                }
            }
            if ((self::$callbacks[$tweenId] ?? null) === []) {
                unset(self::$callbacks[$tweenId]);
            }

            foreach (self::$steps[$tweenId] ?? [] as $step => $closure) {
                if (self::ownerOf($closure) === $owner) {
                    unset(self::$steps[$tweenId][$step]);
                }
            }
            if ((self::$steps[$tweenId] ?? null) === []) {
                unset(self::$steps[$tweenId]);
            }

            $setter = self::$setters[$tweenId][0] ?? null;
            if ($setter !== null && self::ownerOf($setter) === $owner) {
                unset(self::$setters[$tweenId]);
                Bindings::tweenCancel($tweenId);
            }
        }
    }

    /**
     * The number of tweens and sequences with callbacks waiting to run.
     */
    public static function getRegisteredCount(): int
    {
        return \count(self::$callbacks + self::$setters + self::$steps);
    }

    private static function forget(int $tweenId): void
    {
        unset(self::$callbacks[$tweenId], self::$setters[$tweenId], self::$steps[$tweenId], self::$handles[$tweenId]);
    }

    /**
     * @param list<mixed> $arguments
     */
    private static function run(?Closure $closure, array $arguments, string $context): void
    {
        if ($closure === null) {
            return;
        }

        // A callback that throws is reported; the other tweens' callbacks still run.
        try {
            $closure(...$arguments);
        } catch (Throwable $throwable) {
            ScriptExceptions::report($throwable, $context);
        }
    }

    /**
     * @param list<float> $values
     */
    private static function toValue(array $values, string $valueType): float|Vector2|Vector3|Color
    {
        return match ($valueType) {
            'Vector2' => new Vector2($values[0] ?? 0.0, $values[1] ?? 0.0),
            'Vector3' => new Vector3($values[0] ?? 0.0, $values[1] ?? 0.0, $values[2] ?? 0.0),
            'Color' => new Color($values[0] ?? 0.0, $values[1] ?? 0.0, $values[2] ?? 0.0, $values[3] ?? 1.0),
            default => (float) ($values[0] ?? 0.0),
        };
    }

    private static function ownerOf(Closure $closure): ?Behaviour
    {
        $owner = (new ReflectionFunction($closure))->getClosureThis();
        return $owner instanceof Behaviour ? $owner : null;
    }
}
