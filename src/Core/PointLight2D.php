<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use Lenga\Engine\Attributes\Min;
use Lenga\Engine\Internal\ColorBridge;
use function is_array;

/**
 * Lights 2D sprites and shapes in a circle around its GameObject's position.
 *
 * The light is brightest at its centre and fades out towards
 * {@see PointLight2D::$radius}. Change its {@see PointLight2D::$intensity},
 * {@see PointLight2D::$color} or radius from a script for effects such as a
 * flickering torch or a glow that grows on a power-up, or tween them with
 * {@see \Lenga\Engine\Tweening\Tween::lightIntensityTo()} and the other light tweens.
 * Set its shadows and affected layers in the Inspector.
 */
final class PointLight2D extends Component
{
    /**
     * Wraps an existing PointLight2D component.
     *
     * The engine creates PointLight2D wrappers. Use
     * {@see GameObject::addComponent()} or {@see GameObject::getComponent()}
     * in scripts.
     *
     * @internal
     *
     * @param GameObject $gameObject The GameObject that owns the component.
     * @param int $componentId The engine's identifier for the component.
     */
    public function __construct(GameObject $gameObject, int $componentId)
    {
        parent::__construct($gameObject, $componentId, 'PointLight2D');
    }

    /**
     * How bright the light is.
     *
     * `0.0` gives no light; higher values brighten everything the light
     * reaches. Values below `0.0` are treated as `0.0`. Defaults to `1.0`.
     */
    #[Min(0)]
    public float $intensity {
        get => (float) ($this->getState()['intensity'] ?? 1.0);

        set(float $value) {
            NativeEngine::call('point_light2d_set_intensity', $this->componentId, $value);
        }
    }

    /**
     * How far the light reaches from its centre, in world units.
     *
     * Values below `0.001` are treated as `0.001`. Defaults to `8.0`.
     */
    #[Min(0.001)]
    public float $radius {
        get => (float) ($this->getState()['radius'] ?? 8.0);

        set(float $value) {
            NativeEngine::call('point_light2d_set_radius', $this->componentId, $value);
        }
    }

    /**
     * How quickly the light fades from its centre to its edge.
     *
     * `1.0` fades evenly; higher values keep the centre bright and fade
     * closer to the edge. Values below `0.001` are treated as `0.001`.
     * Defaults to `2.0`.
     */
    #[Min(0.001)]
    public float $falloff {
        get => (float) ($this->getState()['falloff'] ?? 2.0);

        set(float $value) {
            NativeEngine::call('point_light2d_set_falloff', $this->componentId, $value);
        }
    }

    /**
     * The colour of the light. Defaults to white.
     */
    public Color $color {
        get => ColorBridge::fromState($this->getState()['color'] ?? null, Color::white());

        set(Color $value) {
            $color = $value->toRGBA();
            NativeEngine::call('point_light2d_set_color', $this->componentId, $color['r'], $color['g'], $color['b'], $color['a']);
        }
    }

    /**
     * @return array{intensity?: float, radius?: float, falloff?: float, color?: array{r?: int, g?: int, b?: int, a?: int}}
     */
    private function getState(): array
    {
        $state = NativeEngine::call('point_light2d_get_state', $this->componentId);

        return is_array($state) ? $state : [];
    }
}
