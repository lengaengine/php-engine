<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use InvalidArgumentException;
use Lenga\Engine\Enumerations\LineTextureMode;
use Lenga\Engine\Internal\ColorBridge;
use function array_is_list;
use function get_debug_type;
use function is_array;

/**
 * Draws a 2D line through a list of points, for lasers, ropes, paths,
 * lightning and other strokes.
 *
 * The line runs from the first point in {@see LineRenderer2D::$positions} to
 * the last. Its width blends from {@see LineRenderer2D::$startWidth} at the
 * first point to {@see LineRenderer2D::$endWidth} at the last, and its colour
 * from {@see LineRenderer2D::$startColor} to {@see LineRenderer2D::$endColor}.
 * Corners are mitred. A corner tighter than 60 degrees is cut flat so it does
 * not spike out.
 *
 * Points are relative to the GameObject, so moving, turning or scaling the
 * GameObject moves the line with it. Set {@see LineRenderer2D::$useWorldSpace}
 * to place the points in the world instead.
 *
 * A texture runs along the line. {@see LineTextureMode::Stretch} draws it once
 * from end to end; {@see LineTextureMode::Tile} repeats it. Change
 * {@see LineRenderer2D::$textureOffset} every frame to scroll it.
 *
 * ```php
 * public function update(): void
 * {
 *     // Redraw a jagged bolt along the GameObject's x axis each frame.
 *     $points = [];
 *     for ($step = 0; $step <= 8; $step++) {
 *         $points[] = new Vector2($step * 0.5, mt_rand(-10, 10) / 40);
 *     }
 *     $this->line->setPositions($points);
 *
 *     // Scroll the texture along the bolt.
 *     $offset = $this->line->textureOffset;
 *     $this->line->textureOffset = new Vector2($offset->x - (Time::deltaTime() * 4.0), 0.0);
 * }
 * ```
 *
 * The line also uses the tint in {@see Renderer2D::$color} and the members
 * it inherits from {@see Renderer}.
 */
final class LineRenderer2D extends Renderer2D
{
    /**
     * Wraps the 2D line renderer component with the given id.
     *
     * @internal The engine creates component objects. Scripts get them from
     *     {@see GameObject::addComponent()} or {@see GameObject::getComponent()}.
     */
    public function __construct(GameObject $gameObject, int $componentId)
    {
        parent::__construct($gameObject, $componentId, 'LineRenderer2D');
    }

    /**
     * The points the line passes through, in order.
     *
     * Reading it returns new Vector2 objects, so assign a whole list to change
     * it. Assigning accepts Vector2 and Vector3 points; the z of a Vector3 is
     * ignored. A line with fewer than two points draws nothing. Defaults to
     * `(-0.5, 0)` and `(0.5, 0)`.
     *
     * @var list<Vector2>
     */
    public array $positions {
        get {
            $positions = [];
            foreach ($this->getState()['positions'] ?? [] as $point) {
                $positions[] = new Vector2((float) ($point['x'] ?? 0.0), (float) ($point['y'] ?? 0.0));
            }
            return $positions;
        }

        set(array $value) {
            $this->setPositions($value);
        }
    }

    /**
     * How many points the line has.
     *
     * Change it by assigning {@see LineRenderer2D::$positions} or calling
     * {@see LineRenderer2D::setPositions()}.
     */
    public int $positionCount {
        get {
            return (int) ($this->getState()['positionCount'] ?? 0);
        }
    }

    /**
     * Whether the points are world positions.
     *
     * When `false`, the points are relative to the GameObject and follow its
     * position, rotation and scale. When `true`, they are world positions and
     * the GameObject's Transform does not move them. Defaults to `false`.
     */
    public bool $useWorldSpace {
        get {
            return (bool) ($this->getState()['useWorldSpace'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('line_renderer2d_set_use_world_space', $this->componentId, $value);
        }
    }

    /**
     * Width of the line at its first point, in world units.
     *
     * Values below `0` are stored as `0`. Defaults to `0.1`.
     */
    public float $startWidth {
        get {
            return (float) ($this->getState()['startWidth'] ?? 0.1);
        }

        set(float $value) {
            NativeEngine::call('line_renderer2d_set_start_width', $this->componentId, $value);
        }
    }

    /**
     * Width of the line at its last point, in world units.
     *
     * Values below `0` are stored as `0`. Defaults to `0.1`.
     */
    public float $endWidth {
        get {
            return (float) ($this->getState()['endWidth'] ?? 0.1);
        }

        set(float $value) {
            NativeEngine::call('line_renderer2d_set_end_width', $this->componentId, $value);
        }
    }

    /**
     * Colour of the line at its first point. Defaults to white.
     */
    public Color $startColor {
        get => ColorBridge::fromState($this->getState()['startColor'] ?? null, Color::white());

        set(Color $value) {
            $rgba = $value->toRGBA();
            NativeEngine::call(
                'line_renderer2d_set_start_color',
                $this->componentId,
                $rgba['r'],
                $rgba['g'],
                $rgba['b'],
                $rgba['a'],
            );
        }
    }

    /**
     * Colour of the line at its last point. Defaults to white.
     */
    public Color $endColor {
        get => ColorBridge::fromState($this->getState()['endColor'] ?? null, Color::white());

        set(Color $value) {
            $rgba = $value->toRGBA();
            NativeEngine::call(
                'line_renderer2d_set_end_color',
                $this->componentId,
                $rgba['r'],
                $rgba['g'],
                $rgba['b'],
                $rgba['a'],
            );
        }
    }

    /**
     * Project-relative path of the image drawn along the line.
     *
     * An empty string draws a solid line. If the file cannot be loaded, a
     * warning is logged and the line draws solid. Defaults to an empty string.
     */
    public string $texturePath {
        get {
            return (string) ($this->getState()['texturePath'] ?? '');
        }

        set(string $value) {
            NativeEngine::call('line_renderer2d_set_texture_path', $this->componentId, $value);
        }
    }

    /**
     * How the texture runs along the line: once from end to end, or repeated.
     *
     * Defaults to {@see LineTextureMode::Stretch}.
     */
    public LineTextureMode $textureMode {
        get {
            return LineTextureMode::tryFrom((string) ($this->getState()['textureMode'] ?? ''))
                ?? LineTextureMode::Stretch;
        }

        set(LineTextureMode $value) {
            NativeEngine::call('line_renderer2d_set_texture_mode', $this->componentId, $value->value);
        }
    }

    /**
     * Moves the texture along the line (x) and across it (y).
     *
     * One unit of x moves a {@see LineTextureMode::Tile} texture by one
     * repeat, and a {@see LineTextureMode::Stretch} texture by the whole line.
     * Change it every frame to scroll the texture. Reading it returns a new
     * Vector2, so assign a whole vector to change it. Defaults to `(0, 0)`.
     */
    public Vector2 $textureOffset {
        get {
            $offset = $this->getState()['textureOffset'] ?? [];
            return new Vector2((float) ($offset['x'] ?? 0.0), (float) ($offset['y'] ?? 0.0));
        }

        set(Vector2 $value) {
            NativeEngine::call('line_renderer2d_set_texture_offset', $this->componentId, $value->x, $value->y);
        }
    }

    /**
     * Replaces every point of the line in one call.
     *
     * Use it when a line changes shape every frame, such as lightning or a
     * rope. Assigning {@see LineRenderer2D::$positions} does the same.
     *
     * @param list<Vector2|Vector3> $points The new points, in order. The z of a
     *     Vector3 is ignored.
     * @throws InvalidArgumentException When `$points` is not a list, or holds
     *     something other than a Vector2 or Vector3.
     */
    public function setPositions(array $points): void
    {
        if (!array_is_list($points)) {
            throw new InvalidArgumentException('LineRenderer2D points must be a list.');
        }

        $coordinates = [];
        foreach ($points as $index => $point) {
            if (!$point instanceof Vector2 && !$point instanceof Vector3) {
                throw new InvalidArgumentException(
                    'LineRenderer2D point ' . $index . ' must be a Vector2 or Vector3, not ' . get_debug_type($point) . '.',
                );
            }
            $coordinates[] = $point->x;
            $coordinates[] = $point->y;
        }

        NativeEngine::call('line_renderer2d_set_positions', $this->componentId, $coordinates);
    }

    /**
     * Moves one point of the line.
     *
     * @param int $index Place of the point in the list, from `0` to
     *     {@see LineRenderer2D::$positionCount} minus one.
     * @param Vector2 $point Where the point goes.
     * @return bool `true` if the point moved, `false` if `$index` is not one of
     *     the line's points.
     */
    public function setPosition(int $index, Vector2 $point): bool
    {
        return (bool) NativeEngine::call(
            'line_renderer2d_set_position',
            $this->componentId,
            $index,
            $point->x,
            $point->y,
        );
    }

    /**
     * @return array{
     *     positions?: list<array{x?: float, y?: float}>,
     *     positionCount?: int,
     *     useWorldSpace?: bool,
     *     startWidth?: float,
     *     endWidth?: float,
     *     startColor?: array{r?: int, g?: int, b?: int, a?: int},
     *     endColor?: array{r?: int, g?: int, b?: int, a?: int},
     *     texturePath?: string,
     *     textureMode?: string,
     *     textureOffset?: array{x?: float, y?: float},
     *     enabled?: bool
     * }
     */
    private function getState(): array
    {
        $state = NativeEngine::call('line_renderer2d_get_state', $this->componentId);

        return is_array($state) ? $state : [];
    }
}
