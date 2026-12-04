<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use Lenga\Engine\Attributes\Min;
use Lenga\Engine\Internal\ColorBridge;
use function is_array;

/**
 * 2D light whose shape comes from a texture mask.
 *
 * Use it for shaped or stylized lighting such as light cones, magical glows and
 * highlights. Change its {@see SpriteLight2D::$color},
 * {@see SpriteLight2D::$intensity}, {@see SpriteLight2D::$falloff} and
 * {@see SpriteLight2D::$size} from a script, or tween them with the light
 * tweens on {@see \Lenga\Engine\Tweening\Tween}. Set its texture, pivot,
 * affected layers and shadows in the Inspector.
 */
final class SpriteLight2D extends Component
{
    /**
     * Wraps the native component with the given instance ID.
     *
     * @internal The engine creates component wrappers. Get one with
     *     {@see GameObject::getComponent()} or add one with {@see GameObject::addComponent()}.
     *
     * @param GameObject $gameObject GameObject the component is attached to.
     * @param int $componentId Native instance ID of the component.
     */
    public function __construct(GameObject $gameObject, int $componentId)
    {
        parent::__construct($gameObject, $componentId, 'SpriteLight2D');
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
            NativeEngine::call('sprite_light2d_set_intensity', $this->componentId, $value);
        }
    }

    /**
     * How quickly the light fades towards the edges of its texture's shape.
     *
     * Values below `0.001` are treated as `0.001`. Defaults to `1.0`.
     */
    #[Min(0.001)]
    public float $falloff {
        get => (float) ($this->getState()['falloff'] ?? 1.0);

        set(float $value) {
            NativeEngine::call('sprite_light2d_set_falloff', $this->componentId, $value);
        }
    }

    /**
     * The width and height of the light in world units.
     *
     * Each side below `0.001` is treated as `0.001`. Defaults to 8 by 8.
     */
    public Vector2 $size {
        get {
            $size = $this->getState()['size'] ?? null;

            return is_array($size)
                ? new Vector2((float) ($size['x'] ?? 8.0), (float) ($size['y'] ?? 8.0))
                : new Vector2(8.0, 8.0);
        }

        set(Vector2 $value) {
            NativeEngine::call('sprite_light2d_set_size', $this->componentId, $value->x, $value->y);
        }
    }

    /**
     * The colour of the light. Defaults to white.
     */
    public Color $color {
        get => ColorBridge::fromState($this->getState()['color'] ?? null, Color::white());

        set(Color $value) {
            $color = $value->toRGBA();
            NativeEngine::call('sprite_light2d_set_color', $this->componentId, $color['r'], $color['g'], $color['b'], $color['a']);
        }
    }

    /**
     * @return array{intensity?: float, falloff?: float, size?: array{x?: float, y?: float}, color?: array{r?: int, g?: int, b?: int, a?: int}}
     */
    private function getState(): array
    {
        $state = NativeEngine::call('sprite_light2d_get_state', $this->componentId);

        return is_array($state) ? $state : [];
    }
}
