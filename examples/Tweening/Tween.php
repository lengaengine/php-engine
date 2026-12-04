<?php

declare(strict_types=1);

namespace Game\Scripts;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Collision2D;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Tweening\EasingFunction;
use Lenga\Engine\Tweening\LoopMode;
use Lenga\Engine\Tweening\Tween;
use Lenga\Engine\Tweening\TweenHandle;
use Lenga\Engine\Tweening\TweenOptions;
use Lenga\Engine\UI\Text;

/**
 * A coin that pops in when the level starts and bobs in place. When the
 * player touches it, it jumps, spins away and counts the score up on the HUD.
 */
final class CoinPickup extends Behaviour
{
    // Assign the HUD's score Text in the Inspector.
    #[Tooltip('HUD text that shows the score.')]
    public ?Text $scoreLabel = null;

    #[Tooltip('Points this coin is worth.')]
    public int $points = 10;

    private static int $score = 0;
    private ?TweenHandle $bob = null;
    private bool $collected = false;

    public function start(): void
    {
        // Grow from nothing with a small overshoot, starting after a short delay.
        Tween::scaleTo(
            $this->transform,
            Vector3::one(),
            0.4,
            TweenOptions::make()->delay(0.2)->ease(EasingFunction::EaseOutBack),
            from: Vector3::zero(),
        );

        // Bob 0.25 units up and back down until the coin is collected.
        // relative() makes the target an offset from where the coin was placed.
        $this->bob = Tween::moveLocalTo(
            $this->transform,
            new Vector3(0.0, 0.25, 0.0),
            0.6,
            TweenOptions::make()
                ->relative()
                ->ease(EasingFunction::EaseInOutSine)
                ->loop(-1, LoopMode::PingPong),
        );
    }

    public function onTriggerEnter2D(Collision2D $collision): void
    {
        if ($this->collected || $collision->otherGameObject?->compareTag('Player') !== true) {
            return;
        }

        $this->collected = true;
        $this->bob?->cancel();
        self::$score += $this->points;

        // A sequence plays its steps in order: jump and spin together, then
        // shrink away. The HUD counts up while the coin disappears.
        Tween::sequence()
            ->then(Tween::moveLocalTo(
                $this->transform,
                new Vector3(0.0, 0.5, 0.0),
                0.2,
                TweenOptions::make()->relative()->ease(EasingFunction::EaseOutQuad),
            ))
            ->with(Tween::rotateLocalTo(
                $this->transform,
                new Vector3(0.0, 0.0, 360.0),
                0.35,
                TweenOptions::make()->relative(),
            ))
            ->then(Tween::scaleTo(
                $this->transform,
                Vector3::zero(),
                0.15,
                TweenOptions::make()->ease(EasingFunction::EaseInBack),
            ))
            ->play(TweenOptions::make()->onComplete(fn () => $this->gameObject->setActive(false)));

        if ($this->scoreLabel !== null) {
            // The label counts from the number it shows when the tween starts,
            // and kicks once so the player notices the change.
            Tween::uiTextNumberTo(
                $this->scoreLabel,
                self::$score,
                0.4,
                TweenOptions::make()->ease(EasingFunction::EaseOutQuad)->replace(),
                prefix: 'Score: ',
            );
            Tween::uiPunchScale($this->scoreLabel, new Vector2(0.25, 0.25), 0.3);
        }
    }
}
