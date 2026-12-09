<?php

declare(strict_types=1);

namespace Lenga\Engine\Tweening;

use Closure;
use Lenga\Engine\Audio\AudioMixer;
use Lenga\Engine\Audio\AudioSource;
use Lenga\Engine\Core\Camera;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\DirectionalLight;
use Lenga\Engine\Core\GlobalLight2D;
use Lenga\Engine\Core\PointLight;
use Lenga\Engine\Core\PointLight2D;
use Lenga\Engine\Core\Quaternion;
use Lenga\Engine\Core\Renderer;
use Lenga\Engine\Core\SpriteLight2D;
use Lenga\Engine\Core\SpriteRenderer;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Internal\Bindings;
use Lenga\Engine\Internal\TweenDispatcher;
use Lenga\Engine\UI\RectTransform;
use Lenga\Engine\UI\UIElement;
use LogicException;
use function max;
use function min;

/**
 * Animates a value smoothly from its current state to a target over a set time.
 *
 * Use tweens for short, gameplay-driven motion: sliding a door open, pulsing a
 * pickup, moving a panel into view, shaking the camera on a hit, or counting a
 * score up. Call a method once when something happens; Lenga then updates the
 * value every frame until the tween ends. Calling it every frame from
 * `update()` starts a new tween each frame.
 *
 * Each tween starts from the value it finds when it starts moving, after its
 * delay. Pass `from:` to start from a value of your own instead: the value
 * jumps there as soon as the tween is created, so a delayed pop-in stays
 * hidden until its turn.
 *
 * Tune delay, easing, loops and callbacks with {@see TweenOptions}, and keep
 * the returned {@see TweenHandle} to pause, speed up, cancel, finish or wait
 * for the tween. Chain tweens one after another with {@see Tween::sequence()}.
 * A tween writes values directly, so move physics-driven objects through the
 * physics API instead.
 *
 * Two tweens on the same value both run, and the one started last wins on
 * each frame. {@see TweenOptions::replace()} stops the older tweens instead,
 * and {@see Tween::cancelAll()} stops every tween on an object.
 *
 * If a tween cannot start, for example because the UI element does not have
 * the requested property, Lenga logs a warning and returns a handle whose
 * {@see TweenHandle::$exists} is false.
 *
 * @example examples/Tweening/Tween.php Pop a collected coin and count the score up on the HUD
 */
final class Tween
{
    /**
     * Moves a Transform to a world-space position.
     *
     * Use it when the destination is a fixed point in the scene, independent of the object's parent.
     *
     * @param Transform $transform The Transform to animate, usually `$this->transform`.
     * @param Vector3 $to The world-space end position, or the offset to move by when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector3|null $from The world-space position to start from. Null starts from the position the Transform has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     * @throws LogicException When the Transform is not part of the running scene.
     */
    public static function moveTo(
        Transform $transform,
        Vector3 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'worldPosition'), self::vector3($to), $duration, $options, self::vector3($from));
    }

    /**
     * Moves a Transform to a position relative to its parent.
     *
     * Local space is usually the better choice for child objects, pickups and weapons,
     * because the motion stays correct when the parent moves.
     *
     * @param Transform $transform The Transform to animate, usually `$this->transform`.
     * @param Vector3 $to The local end position, or the offset to move by when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector3|null $from The local position to start from. Null starts from the position the Transform has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     * @throws LogicException When the Transform is not part of the running scene.
     */
    public static function moveLocalTo(
        Transform $transform,
        Vector3 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localPosition'), self::vector3($to), $duration, $options, self::vector3($from));
    }

    /**
     * Scales a Transform to a local scale.
     *
     * For 2D sprites, leave `z` at `1.0`. To pop an object in, pass
     * `from: Vector3::zero()` with {@see EasingFunction::EaseOutBack}.
     *
     * @param Transform $transform The Transform to animate, usually `$this->transform`.
     * @param Vector3 $to The local end scale, or the amount to add to the current scale when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector3|null $from The local scale to start from. Null starts from the scale the Transform has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     * @throws LogicException When the Transform is not part of the running scene.
     */
    public static function scaleTo(
        Transform $transform,
        Vector3 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localScale'), self::vector3($to), $duration, $options, self::vector3($from));
    }

    /**
     * Rotates a Transform to world-space Euler angles in degrees.
     *
     * For 2D rotation, tween the `z` angle.
     *
     * @param Transform $transform The Transform to animate, usually `$this->transform`.
     * @param Vector3 $toEulerAngles The world-space end rotation in degrees, or the angles to rotate by when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector3|null $from The world-space angles to start from. Null starts from the rotation the Transform has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     * @throws LogicException When the Transform is not part of the running scene.
     */
    public static function rotateTo(
        Transform $transform,
        Vector3 $toEulerAngles,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'worldEulerAngles'), self::vector3($toEulerAngles), $duration, $options, self::vector3($from));
    }

    /**
     * Rotates a Transform to Euler angles in degrees relative to its parent.
     *
     * For 2D rotation, tween the `z` angle. With relative options, `new Vector3(0.0, 0.0, 360.0)` spins the object one full turn.
     *
     * @param Transform $transform The Transform to animate, usually `$this->transform`.
     * @param Vector3 $toEulerAngles The local end rotation in degrees, or the angles to rotate by when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector3|null $from The local angles to start from. Null starts from the rotation the Transform has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     * @throws LogicException When the Transform is not part of the running scene.
     */
    public static function rotateLocalTo(
        Transform $transform,
        Vector3 $toEulerAngles,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localEulerAngles'), self::vector3($toEulerAngles), $duration, $options, self::vector3($from));
    }

    /**
     * Turns a Transform to a world rotation along the shortest arc.
     *
     * Use it when you have a {@see Quaternion}, such as one from
     * {@see Quaternion::lookRotation()}, or when Euler angles would take a
     * long way round or wobble near straight up. The turn never goes past
     * half a circle; for a full spin, tween Euler angles with
     * {@see Tween::rotateTo()} instead.
     *
     * With relative options, the end rotation is the start rotation turned
     * by `$to` around the object's own axes, and
     * {@see LoopMode::Incremental} keeps turning by the same amount on each play.
     *
     * @param Transform $transform The Transform to turn, usually `$this->transform`.
     * @param Quaternion $to The world end rotation, or the turn to add when the options are relative.
     * @param float $duration Length of the tween in seconds, or degrees per second with {@see TweenOptions::speedBased()}.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Quaternion|null $from The world rotation to start from. Null starts from the rotation the Transform has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     * @throws LogicException When the Transform is not part of the running scene.
     */
    public static function rotateToQuaternion(
        Transform $transform,
        Quaternion $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Quaternion $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'worldRotation'), self::quaternion($to), $duration, $options, self::quaternion($from));
    }

    /**
     * Turns a Transform to a rotation relative to its parent, along the shortest arc.
     *
     * It works like {@see Tween::rotateToQuaternion()}, with the rotation
     * measured against the parent, so the object keeps turning with its parent.
     *
     * @param Transform $transform The Transform to turn, usually `$this->transform`.
     * @param Quaternion $to The local end rotation, or the turn to add when the options are relative.
     * @param float $duration Length of the tween in seconds, or degrees per second with {@see TweenOptions::speedBased()}.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Quaternion|null $from The local rotation to start from. Null starts from the rotation the Transform has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     * @throws LogicException When the Transform is not part of the running scene.
     */
    public static function rotateLocalToQuaternion(
        Transform $transform,
        Quaternion $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Quaternion $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localRotation'), self::quaternion($to), $duration, $options, self::quaternion($from));
    }

    /**
     * Turns a Transform smoothly until it faces a point in the world.
     *
     * The object ends facing the point the way {@see Transform::lookAt()}
     * turns it, with no roll. The end rotation is worked out when the tween
     * starts, so a point that moves later is not followed: start a new tween
     * with {@see TweenOptions::replace()} to follow a moving target.
     *
     * ```php
     * // Swing the turret round to the player over half a second.
     * Tween::lookAtTo(
     *     $this->turret,
     *     $this->player->position,
     *     0.5,
     *     TweenOptions::make()->ease(EasingFunction::EaseInOutQuad)->replace(),
     * );
     * ```
     *
     * An object that sits on the point keeps its rotation, and a warning
     * appears in the Console. A look-at tween cannot be relative;
     * {@see TweenOptions::relative()} stops it from starting.
     *
     * @param Transform $transform The Transform to turn.
     * @param Vector3 $worldPoint The point in the world to face.
     * @param float $duration Length of the tween in seconds, or degrees per second with {@see TweenOptions::speedBased()}.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Quaternion|null $from The world rotation to start from. Null starts from the rotation the Transform has when the tween starts.
     * @param Vector3|null $worldUp Direction the object's top turns toward, as in {@see Transform::lookAt()}; null uses {@see Vector3::up()}.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     * @throws LogicException When the Transform is not part of the running scene.
     */
    public static function lookAtTo(
        Transform $transform,
        Vector3 $worldPoint,
        float $duration,
        ?TweenOptions $options = null,
        ?Quaternion $from = null,
        ?Vector3 $worldUp = null,
    ): TweenHandle {
        return self::play(
            self::transformTarget($transform, 'worldRotation'),
            self::vector3($worldPoint),
            $duration,
            $options,
            self::quaternion($from),
            ['lookAt' => true, 'lookAtUp' => self::vector3($worldUp)],
        );
    }

    /**
     * Kicks a Transform's local scale and lets it spring back, like a squash on landing or a button press.
     *
     * The scale swings past its start and settles back on it by the end of
     * the tween. The scale it ends on is the scale it started from.
     *
     * ```php
     * Tween::punchScale($this->transform, new Vector3(0.3, 0.3, 0.3), 0.35);
     * ```
     *
     * @param Transform $transform The Transform to animate.
     * @param Vector3 $punch How far the scale moves on the first swing.
     * @param float $duration Length of the punch in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks. Easing changes how fast the punch plays through its swings.
     * @param float $vibrato How many times the scale swings back and forth. 10 is a lively spring.
     * @param float $elasticity How far the scale swings to the other side of its start, from 0 (never) to 1 (as far as the punch).
     * @param Vector3|null $from The scale to punch around. Null uses the scale the Transform has when the punch starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the punch.
     */
    public static function punchScale(
        Transform $transform,
        Vector3 $punch,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $elasticity = 1.0,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localScale'), self::vector3($punch), $duration, $options, self::vector3($from), self::punch($vibrato, $elasticity));
    }

    /**
     * Kicks a Transform's local position and lets it spring back, like a recoil or a bump.
     *
     * @param Transform $transform The Transform to animate.
     * @param Vector3 $punch The local offset of the first swing.
     * @param float $duration Length of the punch in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks. Easing changes how fast the punch plays through its swings.
     * @param float $vibrato How many times the position swings back and forth.
     * @param float $elasticity How far the position swings to the other side of its start, from 0 (never) to 1 (as far as the punch).
     * @param Vector3|null $from The local position to punch around. Null uses the position the Transform has when the punch starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the punch.
     */
    public static function punchPosition(
        Transform $transform,
        Vector3 $punch,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $elasticity = 1.0,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localPosition'), self::vector3($punch), $duration, $options, self::vector3($from), self::punch($vibrato, $elasticity));
    }

    /**
     * Shakes a Transform's local position, like a camera on an explosion or an object taking a hit.
     *
     * The position jumps around its start in random directions and comes back
     * to it at the end. The same tween shakes the same way every time it is
     * played in the same order, so a replay looks like the original.
     *
     * ```php
     * Tween::shakePosition($this->cameraRig, 0.4, 0.3);
     * ```
     *
     * @param Transform $transform The Transform to shake.
     * @param float|Vector3 $strength How far the shake reaches: one distance for every axis, or one per axis. Use `new Vector3(x, y, 0.0)` to keep a 2D object in its plane.
     * @param float $duration Length of the shake in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks. Easing changes how fast the shake plays through its moves.
     * @param float $vibrato How many times per second the shake changes direction.
     * @param float $randomness How far, in degrees from 0 to 180, each move may turn from straight back. 0 shakes back and forth on one line.
     * @param bool $fadeOut Whether the shake gets smaller towards its end.
     * @param Vector3|null $from The local position to shake around. Null uses the position the Transform has when the shake starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the shake.
     */
    public static function shakePosition(
        Transform $transform,
        float|Vector3 $strength,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $randomness = 90.0,
        bool $fadeOut = true,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localPosition'), self::strength3($strength), $duration, $options, self::vector3($from), self::shake($vibrato, $randomness, $fadeOut));
    }

    /**
     * Shakes a Transform's local rotation, like a screen wobble or a dizzy hit.
     *
     * @param Transform $transform The Transform to shake.
     * @param float|Vector3 $strength How far the shake turns, in degrees: one angle for every axis, or one per axis. Use `new Vector3(0.0, 0.0, angle)` for 2D.
     * @param float $duration Length of the shake in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks.
     * @param float $vibrato How many times per second the shake changes direction.
     * @param float $randomness How far, in degrees from 0 to 180, each move may turn from straight back.
     * @param bool $fadeOut Whether the shake gets smaller towards its end.
     * @param Vector3|null $from The local angles to shake around. Null uses the rotation the Transform has when the shake starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the shake.
     */
    public static function shakeRotation(
        Transform $transform,
        float|Vector3 $strength,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $randomness = 90.0,
        bool $fadeOut = true,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localEulerAngles'), self::strength3($strength), $duration, $options, self::vector3($from), self::shake($vibrato, $randomness, $fadeOut));
    }

    /**
     * Shakes a Transform's local scale, like a wobble on a hit or a jelly bounce.
     *
     * @param Transform $transform The Transform to shake.
     * @param float|Vector3 $strength How far the scale moves: one amount for every axis, or one per axis.
     * @param float $duration Length of the shake in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks.
     * @param float $vibrato How many times per second the shake changes direction.
     * @param float $randomness How far, in degrees from 0 to 180, each move may turn from straight back.
     * @param bool $fadeOut Whether the shake gets smaller towards its end.
     * @param Vector3|null $from The local scale to shake around. Null uses the scale the Transform has when the shake starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the shake.
     */
    public static function shakeScale(
        Transform $transform,
        float|Vector3 $strength,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $randomness = 90.0,
        bool $fadeOut = true,
        ?Vector3 $from = null,
    ): TweenHandle {
        return self::play(self::transformTarget($transform, 'localScale'), self::strength3($strength), $duration, $options, self::vector3($from), self::shake($vibrato, $randomness, $fadeOut));
    }

    /**
     * Moves a UI element to an anchored position.
     *
     * Same as {@see Tween::anchoredPositionTo()}. Use it to slide panels, menus and labels into place.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $to The end value for {@see RectTransform::$anchoredPosition}, in canvas pixels, or the offset when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector2|null $from The anchored position to start from, for example off screen. Null starts from where the element is when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiMoveTo(
        UIElement|RectTransform $target,
        Vector2 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::anchoredPositionTo($target, $to, $duration, $options, $from);
    }

    /**
     * Tweens a UI element's anchored position.
     *
     * The anchored position is the offset from the element's anchor to its pivot,
     * in canvas pixels.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $to The end value for {@see RectTransform::$anchoredPosition}, or the offset when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector2|null $from The anchored position to start from. Null starts from where the element is when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function anchoredPositionTo(
        UIElement|RectTransform $target,
        Vector2 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'anchoredPosition'), self::vector2($to), $duration, $options, self::vector2($from));
    }

    /**
     * Tweens a UI element's scale.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $to The end value for {@see RectTransform::$scale}. `(1, 1)` is the normal size.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector2|null $from The scale to start from. Null starts from the scale the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiScaleTo(
        UIElement|RectTransform $target,
        Vector2 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'scale'), self::vector2($to), $duration, $options, self::vector2($from));
    }

    /**
     * Tweens a UI element's size.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $to The end value for {@see RectTransform::$sizeDelta}, in canvas pixels.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector2|null $from The size to start from. Null starts from the size the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiSizeTo(
        UIElement|RectTransform $target,
        Vector2 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'sizeDelta'), self::vector2($to), $duration, $options, self::vector2($from));
    }

    /**
     * Tweens a UI element's rotation.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param float $toDegrees The end value for {@see RectTransform::$rotation}, in degrees.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The rotation to start from, in degrees. Null starts from the rotation the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiRotateTo(
        UIElement|RectTransform $target,
        float $toDegrees,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'rotation'), [$toDegrees], $duration, $options, self::number($from));
    }

    /**
     * Tweens a UI element's lower anchor.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $to The end value for {@see RectTransform::$anchorMin}, in normalized parent coordinates.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector2|null $from The anchor to start from. Null starts from the anchor the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiAnchorMinTo(
        UIElement|RectTransform $target,
        Vector2 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'anchorMin'), self::vector2($to), $duration, $options, self::vector2($from));
    }

    /**
     * Tweens a UI element's upper anchor.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $to The end value for {@see RectTransform::$anchorMax}, in normalized parent coordinates.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector2|null $from The anchor to start from. Null starts from the anchor the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiAnchorMaxTo(
        UIElement|RectTransform $target,
        Vector2 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'anchorMax'), self::vector2($to), $duration, $options, self::vector2($from));
    }

    /**
     * Tweens a UI element's pivot.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $to The end value for {@see RectTransform::$pivot}, in normalized element coordinates.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Vector2|null $from The pivot to start from. Null starts from the pivot the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiPivotTo(
        UIElement|RectTransform $target,
        Vector2 $to,
        float $duration,
        ?TweenOptions $options = null,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'pivot'), self::vector2($to), $duration, $options, self::vector2($from));
    }

    /**
     * Kicks a UI element's scale and lets it spring back, like a button press or a score pop.
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $punch How far the scale moves on the first swing.
     * @param float $duration Length of the punch in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks.
     * @param float $vibrato How many times the scale swings back and forth.
     * @param float $elasticity How far the scale swings to the other side of its start, from 0 (never) to 1 (as far as the punch).
     * @param Vector2|null $from The scale to punch around. Null uses the scale the element has when the punch starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the punch.
     */
    public static function uiPunchScale(
        UIElement|RectTransform $target,
        Vector2 $punch,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $elasticity = 1.0,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'scale'), self::vector2($punch), $duration, $options, self::vector2($from), self::punch($vibrato, $elasticity));
    }

    /**
     * Kicks a UI element's anchored position and lets it spring back, like a crosshair's recoil when firing.
     *
     * ```php
     * // Kick the crosshair up and let it settle.
     * Tween::uiPunchPosition($this->crosshair, new Vector2(0.0, -12.0), 0.2, vibrato: 4.0, elasticity: 0.3);
     * ```
     *
     * @param UIElement|RectTransform $target The UI element to animate, or its RectTransform.
     * @param Vector2 $punch The offset of the first swing, in canvas pixels.
     * @param float $duration Length of the punch in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks.
     * @param float $vibrato How many times the position swings back and forth.
     * @param float $elasticity How far the position swings to the other side of its start, from 0 (never) to 1 (as far as the punch).
     * @param Vector2|null $from The anchored position to punch around. Null uses the position the element has when the punch starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the punch.
     */
    public static function uiPunchPosition(
        UIElement|RectTransform $target,
        Vector2 $punch,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $elasticity = 1.0,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'anchoredPosition'), self::vector2($punch), $duration, $options, self::vector2($from), self::punch($vibrato, $elasticity));
    }

    /**
     * Shakes a UI element's anchored position, like a wrong-answer shake or a hit on the HUD.
     *
     * @param UIElement|RectTransform $target The UI element to shake, or its RectTransform.
     * @param float|Vector2 $strength How far the shake reaches in canvas pixels: one distance for both axes, or one per axis.
     * @param float $duration Length of the shake in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks.
     * @param float $vibrato How many times per second the shake changes direction.
     * @param float $randomness How far, in degrees from 0 to 180, each move may turn from straight back. 0 shakes back and forth on one line.
     * @param bool $fadeOut Whether the shake gets smaller towards its end.
     * @param Vector2|null $from The anchored position to shake around. Null uses the position the element has when the shake starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the shake.
     */
    public static function uiShakePosition(
        UIElement|RectTransform $target,
        float|Vector2 $strength,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $randomness = 90.0,
        bool $fadeOut = true,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'anchoredPosition'), self::strength2($strength), $duration, $options, self::vector2($from), self::shake($vibrato, $randomness, $fadeOut));
    }

    /**
     * Shakes a UI element's rotation, like a ringing icon.
     *
     * @param UIElement|RectTransform $target The UI element to shake, or its RectTransform.
     * @param float $strength How far the shake turns, in degrees.
     * @param float $duration Length of the shake in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks.
     * @param float $vibrato How many times per second the shake changes direction.
     * @param bool $fadeOut Whether the shake gets smaller towards its end.
     * @param float|null $from The rotation to shake around, in degrees. Null uses the rotation the element has when the shake starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the shake.
     */
    public static function uiShakeRotation(
        UIElement|RectTransform $target,
        float $strength,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        bool $fadeOut = true,
        ?float $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'rotation'), [$strength], $duration, $options, self::number($from), self::shake($vibrato, 0.0, $fadeOut));
    }

    /**
     * Shakes a UI element's scale, like a jelly wobble on a reward.
     *
     * @param UIElement|RectTransform $target The UI element to shake, or its RectTransform.
     * @param float|Vector2 $strength How far the scale moves: one amount for both axes, or one per axis.
     * @param float $duration Length of the shake in seconds.
     * @param TweenOptions|null $options Delay, loops and callbacks.
     * @param float $vibrato How many times per second the shake changes direction.
     * @param float $randomness How far, in degrees from 0 to 180, each move may turn from straight back.
     * @param bool $fadeOut Whether the shake gets smaller towards its end.
     * @param Vector2|null $from The scale to shake around. Null uses the scale the element has when the shake starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the shake.
     */
    public static function uiShakeScale(
        UIElement|RectTransform $target,
        float|Vector2 $strength,
        float $duration,
        ?TweenOptions $options = null,
        float $vibrato = 10.0,
        float $randomness = 90.0,
        bool $fadeOut = true,
        ?Vector2 $from = null,
    ): TweenHandle {
        return self::play(self::rectTarget($target, 'scale'), self::strength2($strength), $duration, $options, self::vector2($from), self::shake($vibrato, $randomness, $fadeOut));
    }

    /**
     * Counts the number shown in a Text or Button up or down to a new value.
     *
     * The tween reads the number in the text when it starts, ignoring the
     * prefix and suffix, and writes `prefix + number + suffix` every frame. Use
     * it for scores, coins and timers.
     *
     * The number is laid out as PHP's `number_format()` lays it out, with the
     * separators you pass. Pass the separators the text already uses, so the
     * tween reads its starting number correctly.
     *
     * ```php
     * // Shows "Score 12,345" when it ends.
     * Tween::uiTextNumberTo($this->scoreText, 12345, 0.6, prefix: 'Score ', thousandsSeparator: ',');
     *
     * // Shows "1.234,50 €".
     * Tween::uiTextNumberTo($this->price, 1234.5, 0.4, decimals: 2, suffix: ' €', decimalSeparator: ',', thousandsSeparator: '.');
     * ```
     *
     * @param UIElement $target A {@see Text} or {@see Button}.
     * @param float $to The number to count to, or the amount to add when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param int $decimals Number of decimal places to show, from 0 to 6.
     * @param string $prefix Text shown before the number, such as `Score `.
     * @param string $suffix Text shown after the number, such as ` pts`.
     * @param float|null $from The number to count from. Null starts from the number in the text when the tween starts.
     * @param string $decimalSeparator The text between the whole number and its decimals.
     * @param string $thousandsSeparator The text between each group of three digits, such as `,` for `12,345`. Empty for none.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiTextNumberTo(
        UIElement $target,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        int $decimals = 0,
        string $prefix = '',
        string $suffix = '',
        ?float $from = null,
        string $decimalSeparator = '.',
        string $thousandsSeparator = '',
    ): TweenHandle {
        return self::play(
            self::uiTarget($target, 'textNumber'),
            [$to],
            $duration,
            $options,
            self::number($from),
            [
                'decimals' => max(0, min(6, $decimals)),
                'prefix' => $prefix,
                'suffix' => $suffix,
                'decimalSeparator' => $decimalSeparator,
                'thousandsSeparator' => $thousandsSeparator,
            ],
        );
    }

    /**
     * Tweens a numeric UI property by name.
     *
     * The named helpers {@see Tween::uiValueTo()}, {@see Tween::uiFontSizeTo()} and
     * {@see Tween::uiOutlineWidthTo()} call this method. Supported names:
     *
     * - `value`: a {@see Slider}'s value
     * - `fontSize`: a {@see Text} or {@see Button}'s font size
     * - `outlineWidth`: a {@see Button}'s outline width
     * - `textNumber`: the number shown in a {@see Text} or {@see Button}; {@see Tween::uiTextNumberTo()} adds formatting
     * - `groupAlpha`: the alpha of any element's {@see \Lenga\Engine\UI\UIGroup}
     *
     * @param UIElement $target The UI element to animate.
     * @param string $property The property name from the list above.
     * @param float $to The end value, or the amount to add when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The value to start from. Null starts from the value the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiPropertyTo(
        UIElement $target,
        string $property,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(self::uiTarget($target, $property), [$to], $duration, $options, self::number($from));
    }

    /**
     * Tweens a Slider's value, for example to drain a health bar smoothly.
     *
     * The value stays within the slider's {@see Slider::$minValue} and {@see Slider::$maxValue}.
     *
     * @param UIElement $target A {@see Slider}.
     * @param float $to The end value, or the amount to add when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The value to start from. Null starts from the slider's value when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiValueTo(
        UIElement $target,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::uiPropertyTo($target, 'value', $to, $duration, $options, $from);
    }

    /**
     * Tweens the font size of a Text or Button, for example for a quick title pop.
     *
     * @param UIElement $target A {@see Text} or {@see Button}.
     * @param float $to The end font size in canvas pixels.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The font size to start from. Null starts from the size the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiFontSizeTo(
        UIElement $target,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::uiPropertyTo($target, 'fontSize', $to, $duration, $options, $from);
    }

    /**
     * Fades a UI element and everything under it, through the alpha of its
     * {@see \Lenga\Engine\UI\UIGroup}. Use it on a panel to fade a whole menu,
     * a dialog or a HUD in or out at once.
     *
     * ```php
     * // Fade the game-over panel in over half a second.
     * Tween::uiGroupAlphaTo($this->gameOverPanel, 1.0, 0.5, from: 0.0);
     * ```
     *
     * The alpha stays between 0 and 1. Elements at alpha 0 still take clicks;
     * turn off {@see \Lenga\Engine\UI\UIGroup::$blocksRaycasts} or
     * {@see \Lenga\Engine\UI\UIGroup::$interactable} on a panel you have faded out.
     *
     * @param UIElement $target Any UI element.
     * @param float $to The end alpha, from 0 to 1, or the amount to add when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The alpha to start from. Null starts from the alpha the element has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiGroupAlphaTo(
        UIElement $target,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::uiPropertyTo($target, 'groupAlpha', $to, $duration, $options, $from);
    }

    /**
     * Tweens a Button's outline width.
     *
     * @param UIElement $target A {@see Button}.
     * @param float $to The end outline width in canvas pixels. 0 hides the outline.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The width to start from. Null starts from the width the button has when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiOutlineWidthTo(
        UIElement $target,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::uiPropertyTo($target, 'outlineWidth', $to, $duration, $options, $from);
    }

    /**
     * Tweens a sprite's colour, which tints its image: fade it out with a
     * transparent colour, or tint it red for a hit and back to white.
     *
     * @param SpriteRenderer $target The sprite to tint.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the sprite's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function spriteColorTo(
        SpriteRenderer $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::play(
            ['type' => 'spriteColor', 'id' => $target->getInstanceId()],
            self::colorChannels($to),
            $duration,
            $options,
            $from !== null ? self::colorChannels($from) : null,
        );
    }

    /**
     * Tweens a UI element's main color, or another color property by name.
     *
     * With the default `color` property, the tween changes a {@see Text}'s text
     * color, an {@see Image}'s tint, or a {@see Button}'s background.
     *
     * ```php
     * Tween::uiColorTo($backdrop, ['r' => 40, 'g' => 40, 'b' => 40, 'a' => 210], 0.18);
     * ```
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param string $property The color to animate: `color`, `textColor`, `backgroundColor`, `hoverColor`, `pressedColor`, `disabledColor`, `fillColor`, `handleColor`, `checkmarkColor` or `outlineColor`. The element must have that color.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        string $property = 'color',
        Color|array|null $from = null,
    ): TweenHandle {
        return self::play(
            self::uiTarget($target, $property),
            self::colorChannels($to),
            $duration,
            $options,
            $from !== null ? self::colorChannels($from) : null,
        );
    }

    /**
     * Tweens a Button's label color.
     *
     * For a {@see Text} element, use {@see Tween::uiColorTo()}.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiTextColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'textColor', $from);
    }

    /**
     * Tweens the background color of a Button or the track color of a Slider.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiBackgroundColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'backgroundColor', $from);
    }

    /**
     * Tweens the fill color of a Slider.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiFillColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'fillColor', $from);
    }

    /**
     * Tweens the handle color of a Slider.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiHandleColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'handleColor', $from);
    }

    /**
     * Tweens the outline color of a Text or Button.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiOutlineColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'outlineColor', $from);
    }

    /**
     * Tweens the background color a Button shows while hovered or selected.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiHoverColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'hoverColor', $from);
    }

    /**
     * Tweens the background color a Button shows while pressed.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiPressedColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'pressedColor', $from);
    }

    /**
     * Tweens the background color a Button shows while it is not interactable.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiDisabledColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'disabledColor', $from);
    }

    /**
     * Tweens the checkmark color of a toggle element.
     *
     * Scripts cannot get a toggle element yet: Lenga has no PHP class for toggles, so this method has no target it can animate.
     *
     * @param UIElement $target The UI element to animate.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the element's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function uiCheckmarkColorTo(
        UIElement $target,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::uiColorTo($target, $to, $duration, $options, 'checkmarkColor', $from);
    }

    /**
     * Tweens a number of your own and hands each new value to a function.
     *
     * Use it for anything that has no tween of its own: a field of your
     * script, a material setting, a light's intensity, a number shown in your
     * own format. The function runs once on every frame the value moves.
     *
     * ```php
     * Tween::valueTo(0.0, $this->score, 1.2, fn (float $value) =>
     *     $this->scoreText->text = number_format($value),
     * );
     * ```
     *
     * A function created inside a {@see \Lenga\Engine\Core\Behaviour} stops
     * being called when that behaviour is destroyed, and the tween stops with it.
     *
     * @param float $from The value to start from.
     * @param float $to The value to end on, or the amount to add when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param Closure(float): void $setter Receives each new value.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function valueTo(
        float $from,
        float $to,
        float $duration,
        Closure $setter,
        ?TweenOptions $options = null,
    ): TweenHandle {
        return self::play(self::valueTarget(1), [$to], $duration, $options, [$from], setter: $setter, valueType: 'float');
    }

    /**
     * Tweens a {@see Vector2} of your own and hands each new value to a function.
     *
     * @param Vector2 $from The value to start from.
     * @param Vector2 $to The value to end on, or the amount to add when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param Closure(Vector2): void $setter Receives each new value.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function valueVector2To(
        Vector2 $from,
        Vector2 $to,
        float $duration,
        Closure $setter,
        ?TweenOptions $options = null,
    ): TweenHandle {
        return self::play(self::valueTarget(2), self::vector2($to), $duration, $options, self::vector2($from), setter: $setter, valueType: 'Vector2');
    }

    /**
     * Tweens a {@see Vector3} of your own and hands each new value to a function.
     *
     * @param Vector3 $from The value to start from.
     * @param Vector3 $to The value to end on, or the amount to add when the options are relative.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param Closure(Vector3): void $setter Receives each new value.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function valueVector3To(
        Vector3 $from,
        Vector3 $to,
        float $duration,
        Closure $setter,
        ?TweenOptions $options = null,
    ): TweenHandle {
        return self::play(self::valueTarget(3), self::vector3($to), $duration, $options, self::vector3($from), setter: $setter, valueType: 'Vector3');
    }

    /**
     * Tweens a {@see Color} of your own and hands each new color to a function.
     *
     * ```php
     * Tween::valueColorTo(Color::white(), Color::red(), 0.2, fn (Color $color) =>
     *     $this->light->color = $color,
     * );
     * ```
     *
     * @param Color $from The color to start from.
     * @param Color $to The color to end on.
     * @param float $duration Length of the tween in seconds. With 0 or less, the value jumps to the end on the next frame.
     * @param Closure(Color): void $setter Receives each new color.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function valueColorTo(
        Color $from,
        Color $to,
        float $duration,
        Closure $setter,
        ?TweenOptions $options = null,
    ): TweenHandle {
        return self::play(
            self::valueTarget(4),
            [$to->r, $to->g, $to->b, $to->a],
            $duration,
            $options,
            [$from->r, $from->g, $from->b, $from->a],
            setter: $setter,
            valueType: 'Color',
        );
    }

    /**
     * Fades an AudioSource's volume, for example to fade music in or out.
     *
     * Volume is linear: 0 is silent and 1 is the clip's full level. Values
     * outside that range stay at its ends.
     *
     * ```php
     * // Fade the music out over two seconds, then stop it.
     * Tween::audioVolumeTo($this->music, 0.0, 2.0, TweenOptions::make()->unscaled()->onComplete(fn () => $this->music->stop()));
     * ```
     *
     * @param AudioSource $source The AudioSource to fade.
     * @param float $to The end volume, from 0 to 1.
     * @param float $duration Length of the fade in seconds. With 0 or less, the volume jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The volume to start from. Null starts from the source's volume when the fade starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the fade.
     */
    public static function audioVolumeTo(
        AudioSource $source,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(['type' => 'audioSourceVolume', 'id' => $source->getInstanceId()], [$to], $duration, $options, self::number($from));
    }

    /**
     * Fades every sound routed through one channel of an audio mixer, for example to duck music under dialogue.
     *
     * The gain is linear: 0 is silent and 1 is the level saved on the mixer. It
     * is the same gain {@see AudioMixer::setChannelGain()} sets, and it stays
     * when the mixer moves to another preset.
     *
     * @param AudioMixer $mixer The mixer that has the channel.
     * @param string $channelId The channel ID saved on the mixer asset.
     * @param float $to The end gain, from 0 to 1.
     * @param float $duration Length of the fade in seconds. With 0 or less, the gain jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The gain to start from. Null starts from the channel's gain when the fade starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the fade.
     */
    public static function mixerChannelGainTo(
        AudioMixer $mixer,
        string $channelId,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(
            ['type' => 'audioMixerChannelGain', 'mixer' => $mixer->assetPath, 'channel' => $channelId],
            [$to],
            $duration,
            $options,
            self::number($from),
        );
    }

    /**
     * Bends an AudioSource's pitch, for example to slow music down on a game over or rev an engine sound.
     *
     * Pitch is a speed multiplier: 1 plays the clip as recorded, 0.5 an octave
     * lower and at half speed, 2 an octave higher at double speed. Pitch never
     * goes below 0.01.
     *
     * ```php
     * // Wind the music down as the game ends.
     * Tween::audioPitchTo($this->music, 0.3, 1.5, TweenOptions::make()->unscaled()->ease(EasingFunction::EaseInQuad));
     * ```
     *
     * @param AudioSource $source The AudioSource to bend.
     * @param float $to The end pitch.
     * @param float $duration Length of the tween in seconds. With 0 or less, the pitch jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The pitch to start from. Null starts from the source's pitch when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function audioPitchTo(
        AudioSource $source,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(['type' => 'audioSourcePitch', 'id' => $source->getInstanceId()], [$to], $duration, $options, self::number($from));
    }

    /**
     * Eases the game's time scale, for example into slow motion on a finishing blow and back out.
     *
     * It changes the same value as {@see \Lenga\Engine\Core\Time::setTimeScale()}:
     * 1 is normal speed, 0.2 slow motion and 0 freezes scaled time. The tween
     * always runs in real time, so it keeps moving while it slows the game down.
     *
     * ```php
     * // Drop into slow motion, hold it, then return to normal speed.
     * Tween::sequence()
     *     ->then(Tween::timeScaleTo(0.2, 0.1))
     *     ->wait(0.6)
     *     ->then(Tween::timeScaleTo(1.0, 0.3, TweenOptions::make()->ease(EasingFunction::EaseInQuad)))
     *     ->play(TweenOptions::make()->unscaled());
     * ```
     *
     * Inside a sequence, the sequence's clock decides: play the sequence with
     * {@see TweenOptions::unscaled()} so slowing the game does not slow the sequence.
     *
     * @param float $to The end time scale. Values below 0 are treated as 0.
     * @param float $duration Length of the tween in real seconds. With 0 or less, the time scale jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The time scale to start from. Null starts from the time scale when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function timeScaleTo(
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(['type' => 'timeScale'], [$to], $duration, $options, self::number($from));
    }

    /**
     * Fades a light's brightness, for a flickering torch, a muzzle flash or a room that lights up.
     *
     * ```php
     * // Flash the muzzle light and let it die away.
     * Tween::lightIntensityTo($this->muzzleLight, 0.0, 0.15, from: 4.0);
     * ```
     *
     * @param PointLight|DirectionalLight|PointLight2D|GlobalLight2D|SpriteLight2D $light The light to change.
     * @param float $to The end intensity. Values below 0 are treated as 0.
     * @param float $duration Length of the tween in seconds. With 0 or less, the intensity jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The intensity to start from. Null starts from the light's intensity when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function lightIntensityTo(
        PointLight|DirectionalLight|PointLight2D|GlobalLight2D|SpriteLight2D $light,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(self::lightTarget($light, 'intensity'), [$to], $duration, $options, self::number($from));
    }

    /**
     * Blends a light's colour, for an alarm that turns the room red or a sky that warms at sunset.
     *
     * @param PointLight|DirectionalLight|PointLight2D|GlobalLight2D|SpriteLight2D $light The light to change.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the color jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the light's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function lightColorTo(
        PointLight|DirectionalLight|PointLight2D|GlobalLight2D|SpriteLight2D $light,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::play(
            self::lightTarget($light, 'color'),
            self::colorChannels($to),
            $duration,
            $options,
            $from !== null ? self::colorChannels($from) : null,
        );
    }

    /**
     * Grows or shrinks how far a 3D point light reaches, in world units.
     *
     * @param PointLight $light The light to change.
     * @param float $to The end range. Values below 0.001 are treated as 0.001.
     * @param float $duration Length of the tween in seconds. With 0 or less, the range jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The range to start from. Null starts from the light's range when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function lightRangeTo(
        PointLight $light,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(self::lightTarget($light, 'range'), [$to], $duration, $options, self::number($from));
    }

    /**
     * Grows or shrinks the circle a 2D point light fills, in world units.
     *
     * ```php
     * // Let the lantern's glow breathe in and out.
     * Tween::lightRadiusTo($this->lantern, 6.0, 1.2, TweenOptions::make()->ease(EasingFunction::EaseInOutSine)->loop(-1, LoopMode::PingPong));
     * ```
     *
     * @param PointLight2D $light The light to change.
     * @param float $to The end radius. Values below 0.001 are treated as 0.001.
     * @param float $duration Length of the tween in seconds. With 0 or less, the radius jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The radius to start from. Null starts from the light's radius when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function lightRadiusTo(
        PointLight2D $light,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(self::lightTarget($light, 'radius'), [$to], $duration, $options, self::number($from));
    }

    /**
     * Zooms a perspective camera by changing its vertical field of view in degrees.
     *
     * A smaller field of view zooms in. Use it for a sniper scope, a sprint
     * effect that widens the view, or a dramatic push-in.
     *
     * @param Camera $camera The camera to zoom.
     * @param float $to The end field of view in degrees. Values below 1 are treated as 1 and values above 179 as 179.
     * @param float $duration Length of the tween in seconds. With 0 or less, the view jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The field of view to start from. Null starts from the camera's field of view when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function cameraFieldOfViewTo(
        Camera $camera,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(['type' => 'camera', 'id' => $camera->getInstanceId(), 'property' => 'fieldOfView'], [$to], $duration, $options, self::number($from));
    }

    /**
     * Zooms an orthographic camera, such as a 2D camera, by changing how much of the world it shows.
     *
     * The size is half the height of the view in world units, so a smaller
     * size zooms in.
     *
     * ```php
     * // Zoom in on the boss as it appears.
     * Tween::cameraOrthographicSizeTo($this->camera, 3.0, 0.8, TweenOptions::make()->ease(EasingFunction::EaseInOutCubic));
     * ```
     *
     * @param Camera $camera The camera to zoom.
     * @param float $to The end size. Values below 0.01 are treated as 0.01.
     * @param float $duration Length of the tween in seconds. With 0 or less, the size jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The size to start from. Null starts from the camera's size when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function cameraOrthographicSizeTo(
        Camera $camera,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(['type' => 'camera', 'id' => $camera->getInstanceId(), 'property' => 'orthographicSize'], [$to], $duration, $options, self::number($from));
    }

    /**
     * Blends the base colour of one material slot on a renderer, for a hit flash on a 3D model or a crystal that glows when charged.
     *
     * The change applies to this renderer only. Other objects that use the
     * same material keep their colour, and the material asset is not changed.
     *
     * @param Renderer $renderer The renderer to tint, such as a MeshRenderer or ModelRenderer.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $to The end color, as a {@see Color} or an array of 0 to 255 channels. Missing array channels are 255.
     * @param float $duration Length of the tween in seconds. With 0 or less, the color jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param int $slot The material slot to tint, counted from 0, as listed under Materials in the Inspector.
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|null $from The color to start from. Null starts from the slot's color when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function materialColorTo(
        Renderer $renderer,
        Color|array $to,
        float $duration,
        ?TweenOptions $options = null,
        int $slot = 0,
        Color|array|null $from = null,
    ): TweenHandle {
        return self::play(
            ['type' => 'materialColor', 'id' => $renderer->getInstanceId(), 'slot' => $slot],
            self::colorChannels($to),
            $duration,
            $options,
            $from !== null ? self::colorChannels($from) : null,
        );
    }

    /**
     * Fades a post-processing layer in or out by changing its weight.
     *
     * Add the layer first with {@see \Lenga\Engine\Rendering\PostProcessing::setOverride()}. A weight
     * of 1 shows the layer in full and 0 leaves the scene's own look.
     *
     * ```php
     * // Flash a red damage vignette and fade it out.
     * PostProcessing::setOverride('damage', $damageLook);
     * Tween::postProcessingWeightTo('damage', 0.0, 0.4, from: 1.0);
     * ```
     *
     * The tween changes the layer in the scene of the script that starts it,
     * and stops if that script's GameObject is destroyed.
     *
     * @param string $key The key the layer was added with.
     * @param float $to The end weight, from 0 to 1.
     * @param float $duration Length of the tween in seconds. With 0 or less, the weight jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The weight to start from. Null starts from the layer's weight when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function postProcessingWeightTo(
        string $key,
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(['type' => 'postProcessingWeight', 'key' => $key], [$to], $duration, $options, self::number($from));
    }

    /**
     * Brightens or darkens the scene's skybox, for a day that turns to dusk or a flash of lightning.
     *
     * It changes the same value as {@see \Lenga\Engine\Rendering\Skybox::setExposure()}. 1 shows the
     * skybox as authored and 0 makes it black. The change lasts until the
     * scene ends or {@see \Lenga\Engine\Rendering\Skybox::clearExposure()} is called, and the scene
     * file is not changed.
     *
     * The tween changes the skybox of the scene of the script that starts
     * it, and stops if that script's GameObject is destroyed.
     *
     * @param float $to The end exposure. Values below 0 are treated as 0.
     * @param float $duration Length of the tween in seconds. With 0 or less, the exposure jumps to the end on the next frame.
     * @param TweenOptions|null $options Delay, easing, loops and callbacks. Null uses {@see TweenOptions::make()}.
     * @param float|null $from The exposure to start from. Null starts from the skybox's exposure when the tween starts.
     * @return TweenHandle A handle to pause, cancel, finish or wait for the tween.
     */
    public static function skyboxExposureTo(
        float $to,
        float $duration,
        ?TweenOptions $options = null,
        ?float $from = null,
    ): TweenHandle {
        return self::play(['type' => 'skyboxExposure'], [$to], $duration, $options, self::number($from));
    }

    /**
     * Pauses every tween and sequence of a group.
     *
     * @param string $group The name given to {@see TweenOptions::group()}.
     * @return int How many tweens paused.
     */
    public static function pauseGroup(string $group): int
    {
        return Bindings::tweenGroupControl($group, 'pause');
    }

    /**
     * Resumes every paused tween and sequence of a group.
     *
     * @param string $group The name given to {@see TweenOptions::group()}.
     * @return int How many tweens resumed.
     */
    public static function resumeGroup(string $group): int
    {
        return Bindings::tweenGroupControl($group, 'resume');
    }

    /**
     * Stops every tween and sequence of a group where they are.
     *
     * The stopped tweens run their {@see TweenOptions::onKill()} callbacks.
     *
     * @param string $group The name given to {@see TweenOptions::group()}.
     * @return int How many tweens stopped.
     */
    public static function cancelGroup(string $group): int
    {
        return Bindings::tweenGroupControl($group, 'cancel');
    }

    /**
     * Moves every tween and sequence of a group to its end and completes it.
     *
     * The completed tweens run their {@see TweenOptions::onComplete()}
     * callbacks. A tween that loops forever ends at the end of its current play.
     *
     * @param string $group The name given to {@see TweenOptions::group()}.
     * @return int How many tweens completed.
     */
    public static function completeGroup(string $group): int
    {
        return Bindings::tweenGroupControl($group, 'complete');
    }

    /**
     * Starts building a sequence: tweens that play one after another or together, with pauses and calls between them.
     *
     * Add steps, then call {@see TweenSequence::play()}. A sequence that is
     * never played is cancelled when the script lets go of it.
     *
     * ```php
     * Tween::sequence()
     *     ->then(Tween::uiMoveTo($this->banner, new Vector2(0.0, 0.0), 0.4, TweenOptions::make()->ease(EasingFunction::EaseOutBack)))
     *     ->wait(1.5)
     *     ->call(fn () => $this->showButtons())
     *     ->then(Tween::uiMoveTo($this->banner, new Vector2(0.0, 300.0), 0.3))
     *     ->play();
     * ```
     */
    public static function sequence(): TweenSequence
    {
        return new TweenSequence();
    }

    /**
     * Stops every tween that changes a value of an object.
     *
     * For a Transform, that is its tweens on position, rotation and scale. For
     * a UI element or its RectTransform, it is every tween on the element. For
     * a light, camera or renderer, it is every tween on that component. The
     * stopped tweens run their {@see TweenOptions::onKill()} callbacks and leave
     * their values where they are. Tweens inside a sequence are stopped with
     * their sequence.
     *
     * @param Transform|UIElement|RectTransform|SpriteRenderer|AudioSource|PointLight|DirectionalLight|PointLight2D|GlobalLight2D|SpriteLight2D|Camera|Renderer $target The object whose tweens stop.
     * @return int How many tweens stopped.
     */
    public static function cancelAll(
        Transform|UIElement|RectTransform|SpriteRenderer|AudioSource|PointLight|DirectionalLight|PointLight2D|GlobalLight2D|SpriteLight2D|Camera|Renderer $target,
    ): int {
        $tweenTarget = match (true) {
            $target instanceof Transform => self::transformTarget($target, 'localPosition'),
            $target instanceof UIElement, $target instanceof RectTransform => self::rectTarget($target, 'anchoredPosition'),
            $target instanceof SpriteRenderer => ['type' => 'spriteColor', 'id' => $target->getInstanceId()],
            $target instanceof AudioSource => ['type' => 'audioSourceVolume', 'id' => $target->getInstanceId()],
            $target instanceof Camera => ['type' => 'camera', 'id' => $target->getInstanceId(), 'property' => 'fieldOfView'],
            $target instanceof Renderer => ['type' => 'materialColor', 'id' => $target->getInstanceId(), 'slot' => 0],
            default => self::lightTarget($target, 'intensity'),
        };

        return Bindings::tweenCancelAll($tweenTarget);
    }

    /**
     * @param array<string, int|string> $target
     * @param list<float> $to
     * @param list<float>|null $from
     * @param array<string, mixed> $settings
     */
    private static function play(
        array $target,
        array $to,
        float $duration,
        ?TweenOptions $options,
        ?array $from = null,
        array $settings = [],
        ?Closure $setter = null,
        string $valueType = 'float',
    ): TweenHandle {
        $options ??= TweenOptions::make();
        $id = Bindings::tweenCreate($target, $to, $duration, [
            ...TweenDispatcher::playbackSettings($options, $setter),
            'relative' => $options->relative,
            'replace' => $options->replace,
            'from' => $from,
            ...$settings,
        ]);
        TweenDispatcher::register($id, $options, $setter, $valueType);

        return new TweenHandle($id);
    }

    /**
     * @return array{type: string, id: int, property: string}
     */
    private static function transformTarget(Transform $transform, string $property): array
    {
        $transformId = $transform->getNativeId();
        if ($transformId === null) {
            throw new LogicException('Tweening requires a native Transform instance.');
        }

        return ['type' => 'transform', 'id' => $transformId, 'property' => $property];
    }

    /**
     * @return array{type: string, id: int, property: string}
     */
    private static function rectTarget(UIElement|RectTransform $target, string $property): array
    {
        $elementId = $target instanceof UIElement ? $target->getId() : $target->getElementId();

        return ['type' => 'rectTransform', 'id' => $elementId, 'property' => $property];
    }

    /**
     * @return array{type: string, id: int, property: string}
     */
    private static function uiTarget(UIElement $target, string $property): array
    {
        return ['type' => 'uiElement', 'id' => $target->getId(), 'property' => $property];
    }

    /**
     * @return array{type: string, id: int, property: string}
     */
    private static function lightTarget(
        PointLight|DirectionalLight|PointLight2D|GlobalLight2D|SpriteLight2D $light,
        string $property,
    ): array {
        return ['type' => 'light', 'id' => $light->getInstanceId(), 'property' => $property];
    }

    /**
     * @return array{type: string, dimensions: int}
     */
    private static function valueTarget(int $dimensions): array
    {
        return ['type' => 'value', 'dimensions' => $dimensions];
    }

    /**
     * @return array{track: string, vibrato: float, elasticity: float}
     */
    private static function punch(float $vibrato, float $elasticity): array
    {
        return ['track' => 'punch', 'vibrato' => $vibrato, 'elasticity' => $elasticity];
    }

    /**
     * @return array{track: string, vibrato: float, randomness: float, fadeOut: bool}
     */
    private static function shake(float $vibrato, float $randomness, bool $fadeOut): array
    {
        return ['track' => 'shake', 'vibrato' => $vibrato, 'randomness' => $randomness, 'fadeOut' => $fadeOut];
    }

    /**
     * @return ($vector is null ? null : list<float>)
     */
    private static function vector3(?Vector3 $vector): ?array
    {
        return $vector !== null ? [$vector->x, $vector->y, $vector->z] : null;
    }

    /**
     * @return ($rotation is null ? null : list<float>)
     */
    private static function quaternion(?Quaternion $rotation): ?array
    {
        return $rotation !== null ? [$rotation->x, $rotation->y, $rotation->z, $rotation->w] : null;
    }

    /**
     * @return ($vector is null ? null : list<float>)
     */
    private static function vector2(?Vector2 $vector): ?array
    {
        return $vector !== null ? [$vector->x, $vector->y] : null;
    }

    /**
     * @return ($value is null ? null : list<float>)
     */
    private static function number(?float $value): ?array
    {
        return $value !== null ? [$value] : null;
    }

    /**
     * @return list<float>
     */
    private static function strength3(float|Vector3 $strength): array
    {
        return $strength instanceof Vector3 ? [$strength->x, $strength->y, $strength->z] : [$strength, $strength, $strength];
    }

    /**
     * @return list<float>
     */
    private static function strength2(float|Vector2 $strength): array
    {
        return $strength instanceof Vector2 ? [$strength->x, $strength->y] : [$strength, $strength];
    }

    /**
     * Channels in the 0 to 255 range the engine's colors use.
     *
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float} $color
     * @return list<float>
     */
    private static function colorChannels(Color|array $color): array
    {
        if ($color instanceof Color) {
            $channels = $color->toRGBA();

            return [(float) $channels['r'], (float) $channels['g'], (float) $channels['b'], (float) $channels['a']];
        }

        return [
            (float) max(0, min(255, $color['r'] ?? $color[0] ?? 255)),
            (float) max(0, min(255, $color['g'] ?? $color[1] ?? 255)),
            (float) max(0, min(255, $color['b'] ?? $color[2] ?? 255)),
            (float) max(0, min(255, $color['a'] ?? $color[3] ?? 255)),
        ];
    }
}
