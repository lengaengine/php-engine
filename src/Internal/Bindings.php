<?php

declare(strict_types=1);

namespace Lenga\Engine\Internal;

use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\NativeEngine;
use Lenga\Engine\Core\Transform;
use LogicException;

/**
 * Internal bridge between PHP and the native C++ runtime.
 *
 * All methods here are meant to be implemented by the native PHP extension.
 * This PHP file mainly exists for:
 *  - autoloading
 *  - static analysis
 *  - IDE completion
 */
final class Bindings
{
    private function __construct()
    {
        // static-only
    }

    // ---------------------------------------------------------------------
    // Behaviour → GameObject
    // ---------------------------------------------------------------------

    /**
     * Look up the GameObject attached to this Behaviour.
     *
     * Native side:
     *   PHP_METHOD(Bindings, getGameObjectForBehaviour)
     */
    public static function getGameObjectForBehaviour(Behaviour $behaviour): GameObject
    {
        throw new LogicException('Bindings::getGameObjectForBehaviour() must be provided by the native extension.');
    }

    // ---------------------------------------------------------------------
    // GameObject core
    // ---------------------------------------------------------------------

    public static function getGameObjectName(int $gameObjectId): string
    {
        throw new LogicException('Bindings::getGameObjectName() must be provided by the native extension.');
    }

    public static function setGameObjectName(int $gameObjectId, string $name): void
    {
        throw new LogicException('Bindings::setGameObjectName() must be provided by the native extension.');
    }

    public static function getGameObjectActiveSelf(int $gameObjectId): bool
    {
        throw new LogicException('Bindings::getGameObjectActiveSelf() must be provided by the native extension.');
    }

    public static function getGameObjectActiveInHierarchy(int $gameObjectId): bool
    {
        throw new LogicException('Bindings::getGameObjectActiveInHierarchy() must be provided by the native extension.');
    }

    public static function setGameObjectActive(int $gameObjectId, bool $active): void
    {
        throw new LogicException('Bindings::setGameObjectActive() must be provided by the native extension.');
    }

    /**
     * Returns a Transform proxy for the given GameObject id.
     */
    public static function getTransformForGameObject(int $gameObjectId): Transform
    {
        throw new LogicException('Bindings::getTransformForGameObject() must be provided by the native extension.');
    }

    // ---------------------------------------------------------------------
    // Transform core
    // ---------------------------------------------------------------------

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    public static function getTransformPosition(int $transformId): array
    {
        throw new LogicException('Bindings::getTransformPosition() must be provided by the native extension.');
    }

    public static function setTransformPosition(
        int $transformId,
        float $x,
        float $y,
        float $z,
    ): void {
        throw new LogicException('Bindings::setTransformPosition() must be provided by the native extension.');
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    public static function getTransformRotation(int $transformId): array
    {
        throw new LogicException('Bindings::getTransformRotation() must be provided by the native extension.');
    }

    public static function setTransformRotation(
        int $transformId,
        float $x,
        float $y,
        float $z,
    ): void {
        throw new LogicException('Bindings::setTransformRotation() must be provided by the native extension.');
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    public static function getTransformScale(int $transformId): array
    {
        throw new LogicException('Bindings::getTransformScale() must be provided by the native extension.');
    }

    public static function setTransformScale(
        int $transformId,
        float $x,
        float $y,
        float $z,
    ): void {
        throw new LogicException('Bindings::setTransformScale() must be provided by the native extension.');
    }

    // Direction vectors – returned as [x, y, z] and wrapped in Vector3 in PHP

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    public static function getTransformForward(int $transformId): array
    {
        throw new LogicException('Bindings::getTransformForward() must be provided by the native extension.');
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    public static function getTransformUp(int $transformId): array
    {
        throw new LogicException('Bindings::getTransformUp() must be provided by the native extension.');
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    public static function getTransformRight(int $transformId): array
    {
        throw new LogicException('Bindings::getTransformRight() must be provided by the native extension.');
    }

    // ---------------------------------------------------------------------
    // Tweening
    // ---------------------------------------------------------------------

    /**
     * Creates a tween. See src/PhpBridge/PhpBridgeTweening.cpp for the target and option keys.
     *
     * @param array<string, int|string> $target
     * @param list<float> $to
     * @param array<string, mixed> $options
     */
    public static function tweenCreate(array $target, array $to, float $duration, array $options): int
    {
        return NativeEngine::call('tween_create', $target, $to, $duration, $options);
    }

    public static function tweenSequenceCreate(): int
    {
        return NativeEngine::call('tween_sequence_create');
    }

    public static function tweenSequenceAppend(int $sequenceId, int $tweenId, bool $join): bool
    {
        return NativeEngine::call('tween_sequence_append', $sequenceId, $tweenId, $join);
    }

    public static function tweenSequenceAppendInterval(int $sequenceId, float $seconds): bool
    {
        return NativeEngine::call('tween_sequence_append_interval', $sequenceId, $seconds);
    }

    public static function tweenSequenceAppendCallback(int $sequenceId): ?int
    {
        return NativeEngine::call('tween_sequence_append_callback', $sequenceId);
    }

    /**
     * @param array<string, mixed> $options
     */
    public static function tweenSequencePlay(int $sequenceId, array $options): bool
    {
        return NativeEngine::call('tween_sequence_play', $sequenceId, $options);
    }

    public static function tweenPause(int $tweenId): bool
    {
        return NativeEngine::call('tween_pause', $tweenId);
    }

    public static function tweenResume(int $tweenId): bool
    {
        return NativeEngine::call('tween_resume', $tweenId);
    }

    public static function tweenCancel(int $tweenId): bool
    {
        return NativeEngine::call('tween_cancel', $tweenId);
    }

    public static function tweenComplete(int $tweenId): bool
    {
        return NativeEngine::call('tween_complete', $tweenId);
    }

    public static function tweenState(int $tweenId): ?string
    {
        return NativeEngine::call('tween_state', $tweenId);
    }

    public static function tweenGetTimeScale(int $tweenId): ?float
    {
        return NativeEngine::call('tween_get_time_scale', $tweenId);
    }

    public static function tweenSetTimeScale(int $tweenId, float $scale): bool
    {
        return NativeEngine::call('tween_set_time_scale', $tweenId, $scale);
    }

    /**
     * @param array<string, int|string> $target
     */
    public static function tweenCancelAll(array $target): int
    {
        return NativeEngine::call('tween_cancel_all', $target);
    }

    /**
     * Pauses, resumes, cancels or completes every tween of a group.
     *
     * @param string $action One of pause, resume, cancel or complete.
     * @return int How many tweens the action changed.
     */
    public static function tweenGroupControl(string $group, string $action): int
    {
        return NativeEngine::call('tween_group_control', $group, $action);
    }
}
