<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use Lenga\Engine\Attributes\Min;
use Lenga\Engine\Enumerations\ShadowCascadeCount;
use Lenga\Engine\Internal\ColorBridge;
use function is_array;

/**
 * A light that shines in one direction across the whole 3D scene, like sunlight.
 *
 * The light has no position: every object is lit from the same direction, which
 * comes from the rotation of the light's GameObject. Rotate its
 * {@see Component::$gameObject} transform to change the time of day or the
 * shadow angle. A directional light can also cast shadows, split into
 * cascades along the camera's view and tuned with the shadow properties below.
 */
final class DirectionalLight extends Component
{
    /**
     * Wraps the directional light component with the given id.
     *
     * @internal The engine creates component objects. Scripts get them from
     *     {@see GameObject::addComponent()} or {@see GameObject::getComponent()}.
     */
    public function __construct(GameObject $gameObject, int $componentId)
    {
        parent::__construct($gameObject, $componentId, 'DirectionalLight');
    }

    /**
     * How bright the light is. Higher values are brighter.
     *
     * Defaults to `1.0`.
     */
    #[Min(0)]
    public float $intensity {
        get {
            return (float) ($this->getState()['intensity'] ?? 1.0);
        }

        set(float $value) {
            NativeEngine::call('directional_light_set_intensity', $this->componentId, $value);
        }
    }

    /**
     * Whether the light casts shadows. Shown as Cast Shadows in the Inspector.
     *
     * Defaults to `true`.
     */
    public bool $shadowsEnabled {
        get {
            return (bool) ($this->getState()['shadowsEnabled'] ?? true);
        }

        set(bool $value) {
            NativeEngine::call('directional_light_set_shadows_enabled', $this->componentId, $value);
        }
    }

    /**
     * How dark the shadows this light casts are.
     *
     * 0 gives no visible shadow and 1 gives the darkest shadow, as direct
     * sunlight casts. Lower it to let more light into shadowed areas.
     * Defaults to `1.0`.
     */
    #[Min(0)]
    public float $shadowStrength {
        get {
            return (float) ($this->getState()['shadowStrength'] ?? 1.0);
        }

        set(float $value) {
            NativeEngine::call('directional_light_set_shadow_strength', $this->componentId, $value);
        }
    }

    /**
     * How far from the active camera shadows are drawn, in world units.
     *
     * The shadow is split into cascades along the camera's view up to this
     * distance, and fades out just before it. Shorter distances give sharper
     * shadows. Values around `20` to `60` suit most scenes. Defaults to `50.0`.
     */
    #[Min(1)]
    public float $shadowDistance {
        get {
            return (float) ($this->getState()['shadowDistance'] ?? 50.0);
        }

        set(float $value) {
            NativeEngine::call('directional_light_set_shadow_distance', $this->componentId, $value);
        }
    }

    /**
     * How far shadow surfaces are pushed away from the light, in shadow-map
     * texels. Shown as Depth Bias in the Inspector.
     *
     * Raise it when lit surfaces show striped or speckled shadow; lower it
     * when shadows start too far from the objects that cast them. Defaults
     * to `1.0`; the engine keeps it between `0` and `10`.
     */
    #[Min(0)]
    public float $shadowDepthBias {
        get {
            return (float) ($this->getState()['shadowDepthBias'] ?? 1.0);
        }

        set(float $value) {
            NativeEngine::call('directional_light_set_shadow_depth_bias', $this->componentId, $value);
        }
    }

    /**
     * How far shadow surfaces are pushed in along their normals, in
     * shadow-map texels. Shown as Normal Bias in the Inspector.
     *
     * Raise it when surfaces that face away from the light show shadow
     * stripes; lower it when thin objects lose their shadows. Defaults to
     * `1.0`; the engine keeps it between `0` and `10`.
     */
    #[Min(0)]
    public float $shadowNormalBias {
        get {
            return (float) ($this->getState()['shadowNormalBias'] ?? 1.0);
        }

        set(float $value) {
            NativeEngine::call('directional_light_set_shadow_normal_bias', $this->componentId, $value);
        }
    }

    /**
     * Whether shadow edges are softened. Off gives hard edges, which cost less
     * to draw.
     *
     * Defaults to `true`.
     */
    public bool $softShadows {
        get {
            return (bool) ($this->getState()['softShadows'] ?? true);
        }

        set(bool $value) {
            NativeEngine::call('directional_light_set_soft_shadows', $this->componentId, $value);
        }
    }

    /**
     * How many cascades the shadow is split into. More cascades keep shadows
     * sharp close to the camera across a long Shadow Distance.
     *
     * Defaults to four. In a web build the engine draws at most two.
     */
    public ShadowCascadeCount $shadowCascadeCount {
        get {
            return ShadowCascadeCount::tryFrom((int) ($this->getState()['shadowCascadeCount'] ?? 4))
                ?? ShadowCascadeCount::Four;
        }

        set(ShadowCascadeCount $value) {
            NativeEngine::call('directional_light_set_shadow_cascade_count', $this->componentId, $value->value);
        }
    }

    /**
     * Where each cascade after the first begins with four cascades, as a
     * fraction of the Shadow Distance: `x` for the second cascade, `y` for the third and `z` for the
     * fourth. Two cascades use {@see DirectionalLight::$shadowCascade2Split}.
     *
     * Defaults to `(0.067, 0.2, 0.467)`.
     */
    public Vector3 $shadowCascadeSplits {
        get {
            $splits = $this->getState()['shadowCascadeSplits'] ?? [];

            return new Vector3(
                (float) ($splits['x'] ?? 0.067),
                (float) ($splits['y'] ?? 0.2),
                (float) ($splits['z'] ?? 0.467),
            );
        }

        set(Vector3 $value) {
            NativeEngine::call('directional_light_set_shadow_cascade_splits', $this->componentId, $value->x, $value->y, $value->z);
        }
    }

    /**
     * Where the second cascade begins with two cascades, as a fraction of the
     * Shadow Distance.
     *
     * Defaults to `0.25`.
     */
    #[Min(0)]
    public float $shadowCascade2Split {
        get {
            return (float) ($this->getState()['shadowCascade2Split'] ?? 0.25);
        }

        set(float $value) {
            NativeEngine::call('directional_light_set_shadow_cascade_2_split', $this->componentId, $value);
        }
    }

    /**
     * The fraction of each cascade, at its far end, over which it blends into
     * the next. The last cascade fades out over the same fraction before the
     * Shadow Distance.
     *
     * Defaults to `0.2`.
     */
    #[Min(0)]
    public float $shadowCascadeBlend {
        get {
            return (float) ($this->getState()['shadowCascadeBlend'] ?? 0.2);
        }

        set(float $value) {
            NativeEngine::call('directional_light_set_shadow_cascade_blend', $this->componentId, $value);
        }
    }

    /**
     * Reads {@see DirectionalLight::$shadowDepthBias}. A value set here is not
     * used: the bias is measured in shadow-map texels, so an older depth
     * offset doesn't carry over.
     *
     * @deprecated Removed in 0.13.0. Use {@see DirectionalLight::$shadowDepthBias} and {@see DirectionalLight::$shadowNormalBias}.
     */
    public float $shadowBias {
        get {
            return $this->shadowDepthBias;
        }

        set(float $value) {
        }
    }

    /**
     * Reads {@see DirectionalLight::$shadowDistance}, which sets the area the
     * shadow covers. A value set here is not used.
     *
     * @deprecated Removed in 0.13.0. Use {@see DirectionalLight::$shadowDistance}.
     */
    public float $shadowProjectionSize {
        get {
            return $this->shadowDistance;
        }

        set(float $value) {
        }
    }

    /**
     * The color of the light.
     *
     * Defaults to white.
     */
    public Color $color {
        get => ColorBridge::fromState($this->getState()['color'] ?? null, Color::white());

        set(Color $value) {
            $color = $value->toRGBA();
            NativeEngine::call('directional_light_set_color', $this->componentId, $color['r'], $color['g'], $color['b'], $color['a']);
        }
    }

    /**
     * Returns the light color as red, green, blue and alpha values from 0 to 255.
     *
     * Use {@see DirectionalLight::$color} to read it as a {@see Color}.
     *
     * @return array{r: int, g: int, b: int, a: int} The channels keyed `r`, `g`, `b` and `a`.
     */
    public function getColor(): array
    {
        return $this->color->toRGBA();
    }

    /**
     * Sets the light color from a {@see Color}, an array of channels, or separate
     * channel values from 0 to 255.
     *
     * ```php
     * $light->setColor(Color::white());
     * $light->setColor(['r' => 255, 'g' => 240, 'b' => 220]);
     * $light->setColor(255, 240, 220);
     * ```
     *
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|int $red
     *     A Color, an array keyed `r`, `g`, `b`, `a` or `0` to `3`, or the red
     *     channel from 0 to 255.
     * @param int|null $green The green channel from 0 to 255. Required when `$red` is a number.
     * @param int|null $blue The blue channel from 0 to 255. Required when `$red` is a number.
     * @param int $alpha The alpha channel from 0 to 255. Used only when `$red` is a number.
     * @throws \InvalidArgumentException When `$red` is a number and `$green` or `$blue` is missing.
     */
    public function setColor(Color|array|int $red, ?int $green = null, ?int $blue = null, int $alpha = 255): void
    {
        $color = ColorBridge::toNative($red, $green, $blue, $alpha);
        NativeEngine::call('directional_light_set_color', $this->componentId, $color['r'], $color['g'], $color['b'], $color['a']);
    }

    /**
     * @return array{
     *     intensity?: float,
     *     shadowsEnabled?: bool,
     *     shadowStrength?: float,
     *     shadowDistance?: float,
     *     shadowDepthBias?: float,
     *     shadowNormalBias?: float,
     *     softShadows?: bool,
     *     shadowCascadeCount?: int,
     *     shadowCascadeSplits?: array{x?: float, y?: float, z?: float},
     *     shadowCascade2Split?: float,
     *     shadowCascadeBlend?: float,
     *     color?: array{r?: int, g?: int, b?: int, a?: int},
     *     enabled?: bool
     * }
     */
    private function getState(): array
    {
        /** @var array{
         *     intensity?: float,
         *     shadowsEnabled?: bool,
         *     shadowStrength?: float,
         *     shadowDistance?: float,
         *     shadowDepthBias?: float,
         *     shadowNormalBias?: float,
         *     softShadows?: bool,
         *     shadowCascadeCount?: int,
         *     shadowCascadeSplits?: array{x?: float, y?: float, z?: float},
         *     shadowCascade2Split?: float,
         *     shadowCascadeBlend?: float,
         *     color?: array{r?: int, g?: int, b?: int, a?: int},
         *     enabled?: bool
         * } $state
         */
        $state = NativeEngine::call('directional_light_get_state', $this->componentId);

        return is_array($state) ? $state : [];
    }
}
