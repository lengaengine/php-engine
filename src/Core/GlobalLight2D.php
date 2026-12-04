<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use Lenga\Engine\Attributes\Min;
use Lenga\Engine\Internal\ColorBridge;
use function is_array;

/**
 * A 2D light that lights a 2D scene evenly with one color and brightness.
 *
 * Use it to set the overall mood of a 2D scene, such as a dark night tint,
 * before placing local lights like {@see PointLight2D} and {@see SpriteLight2D}.
 * Change its {@see GlobalLight2D::$color} and {@see GlobalLight2D::$intensity}
 * from a script for a day-night cycle or a lightning flash, or tween them with
 * {@see \Lenga\Engine\Tweening\Tween::lightColorTo()} and
 * {@see \Lenga\Engine\Tweening\Tween::lightIntensityTo()}. Set the layers it
 * affects in the Inspector.
 */
final class GlobalLight2D extends Component
{
    /**
     * Wraps the global 2D light component with the given id.
     *
     * @internal The engine creates component objects. Scripts get them from
     *     {@see GameObject::addComponent()} or {@see GameObject::getComponent()}.
     */
    public function __construct(GameObject $gameObject, int $componentId)
    {
        parent::__construct($gameObject, $componentId, 'GlobalLight2D');
    }

    /**
     * How bright the light is.
     *
     * `0.0` leaves the scene unlit; `1.0` shows sprites at their own colours.
     * Values below `0.0` are treated as `0.0`. Defaults to `1.0`.
     */
    #[Min(0)]
    public float $intensity {
        get => (float) ($this->getState()['intensity'] ?? 1.0);

        set(float $value) {
            NativeEngine::call('global_light2d_set_intensity', $this->componentId, $value);
        }
    }

    /**
     * The colour of the light. Defaults to white.
     */
    public Color $color {
        get => ColorBridge::fromState($this->getState()['color'] ?? null, Color::white());

        set(Color $value) {
            $color = $value->toRGBA();
            NativeEngine::call('global_light2d_set_color', $this->componentId, $color['r'], $color['g'], $color['b'], $color['a']);
        }
    }

    /**
     * @return array{intensity?: float, color?: array{r?: int, g?: int, b?: int, a?: int}}
     */
    private function getState(): array
    {
        $state = NativeEngine::call('global_light2d_get_state', $this->componentId);

        return is_array($state) ? $state : [];
    }
}
