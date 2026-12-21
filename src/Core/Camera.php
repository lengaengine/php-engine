<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use Lenga\Engine\Attributes\Min;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Exceptions\LengaRuntimeException;

/**
 * Draws the scene from the position and rotation of its GameObject.
 *
 * Add a Camera to a GameObject to view the scene through it. The game is
 * drawn with the main camera, which {@see Camera::getMain()} returns: the
 * first enabled camera marked {@see Camera::$primary} on an active
 * GameObject, otherwise the first enabled camera on an active GameObject.
 *
 * Move or rotate the camera through its GameObject's {@see Transform}. Use
 * {@see Camera::$projection} to choose between a perspective view, where
 * distant objects look smaller, and an orthographic view, where they keep
 * their size. To follow a target, keep the view inside bounds or shake the
 * view, add a {@see CameraRig} to the same GameObject.
 *
 * @example examples/Core/Camera.php Zoom the main camera with the keyboard
 */
final class Camera extends Component
{
    /**
     * Wraps the native component with the given instance ID.
     *
     * @internal The engine creates component wrappers. Get one with
     *     {@see Camera::getMain()}, {@see GameObject::getComponent()} or
     *     {@see GameObject::addComponent()}.
     *
     * @param GameObject $gameObject GameObject the component is attached to.
     * @param int $componentId Native instance ID of the component.
     */
    public function __construct(GameObject $gameObject, int $componentId)
    {
        parent::__construct($gameObject, $componentId, 'Camera');
    }

    /**
     * Returns the camera the game is drawn with.
     *
     * That is the first enabled camera marked {@see Camera::$primary} on an
     * active GameObject, otherwise the first enabled camera on an active
     * GameObject, in hierarchy order.
     *
     * The engine chooses the camera on every call, so the result follows
     * cameras enabled, disabled or made primary since the previous call.
     *
     * @return Camera|null The main camera, or null when no camera qualifies.
     */
    public static function getMain(): ?Camera
    {
        $camera = GameObject::wrapNativeComponentLookupData(NativeEngine::call('camera_get_main'));

        return $camera instanceof self ? $camera : null;
    }

    /**
     * Whether this camera is the one the game is drawn with.
     *
     * When several enabled cameras on active GameObjects are marked primary,
     * the first in hierarchy order is used. Matches the Primary checkbox in
     * the Inspector. Defaults to `false`.
     */
    public bool $primary {
        get {
            return (bool) ($this->getState()['primary'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('camera_set_primary', $this->componentId, $value);
        }
    }

    /**
     * How the camera projects the scene: `Perspective` or `Orthographic`.
     *
     * A perspective camera draws distant objects smaller and uses
     * {@see Camera::$fieldOfView}. An orthographic camera draws objects at the
     * same size at any distance and uses {@see Camera::$orthographicSize}.
     * Any value other than `Orthographic` or `orthographic` sets
     * `Perspective`. Defaults to `Perspective`.
     */
    public string $projection {
        get {
            return (string) ($this->getState()['projection'] ?? 'Perspective');
        }

        set(string $value) {
            NativeEngine::call('camera_set_projection', $this->componentId, $value);
        }
    }

    /**
     * Vertical viewing angle of a perspective camera, in degrees.
     *
     * Smaller values zoom in and larger values show more of the scene. Values
     * below 1 are treated as 1 and values above 179 as 179. Defaults to `60`.
     */
    #[Range(1, 179)]
    public float $fieldOfView {
        get {
            return (float) ($this->getState()['fieldOfView'] ?? 60.0);
        }

        set(float $value) {
            NativeEngine::call('camera_set_field_of_view', $this->componentId, $value);
        }
    }

    /**
     * How much of the world an orthographic view shows, in world units.
     *
     * In a 2D scene it is half the height of the view, so larger values zoom
     * out. A 2D perspective camera also uses it to frame the view. A
     * {@see CameraRig} can ease it toward {@see CameraRig::$targetSize}.
     * Values below 0.01 are treated as 0.01. Defaults to `5`.
     */
    #[Min(0.01)]
    public float $orthographicSize {
        get {
            return (float) ($this->getState()['orthographicSize'] ?? 5.0);
        }

        set(float $value) {
            NativeEngine::call('camera_set_orthographic_size', $this->componentId, $value);
        }
    }

    /**
     * Near edge of the visible range of a 3D camera, in world units along
     * its view. Raise it when distant surfaces flicker through each other.
     * Defaults to 0.1 and cannot be closer than 0.001.
     */
    #[Min(0.001)]
    public float $nearClipPlane {
        get {
            return (float) ($this->getState()['nearClipPlane'] ?? 0.1);
        }

        set(float $value) {
            NativeEngine::call('camera_set_near_clip_plane', $this->componentId, $value);
        }
    }

    /**
     * Far edge of the visible range of a 3D camera, in world units along
     * its view. Defaults to 1000. The rendered far plane stays beyond
     * {@see Camera::$nearClipPlane}.
     */
    public float $farClipPlane {
        get {
            return (float) ($this->getState()['farClipPlane'] ?? 1000.0);
        }

        set(float $value) {
            NativeEngine::call('camera_set_far_clip_plane', $this->componentId, $value);
        }
    }

    /**
     * The width of the area this camera draws into divided by its height.
     *
     * A 16:9 window gives about `1.78`, a 21.5:9 window about `2.39` and a
     * 16:10 window `1.6`. The engine reads it live from the area the game is
     * drawn in: the game window, the Game view in the editor, or the page's
     * canvas in a Web build. A Pixel Perfect camera draws into its reference
     * resolution, so it gives that resolution's shape. The value changes
     * when the player resizes the window, so read it when you need it.
     *
     * Use it to work out how wide the view is: an orthographic camera in a
     * 2D scene shows `$camera->orthographicSize * 2 * $camera->aspect` world
     * units across. To find where an edge of the view is in the world, use
     * {@see Camera::viewportToWorldPoint()}.
     *
     * Gives `0` while there is no area to draw into.
     *
     * @throws LengaRuntimeException When the camera is no longer in a running game.
     */
    public float $aspect {
        get {
            $aspect = NativeEngine::call('camera_get_aspect', $this->componentId);
            if (!\is_float($aspect) && !\is_int($aspect)) {
                throw new LengaRuntimeException(
                    'Camera::$aspect needs a Camera that is in the running game. This Camera has been destroyed or its scene is not running.',
                );
            }

            return (float) $aspect;
        }
    }

    /**
     * Finds the world point at a position in this camera's view.
     *
     * Give the position as a viewport point:
     *
     * - `x` runs from `0` at the left edge of what the player sees to `1` at
     *   the right edge.
     * - `y` runs from `0` at the bottom edge to `1` at the top edge, in 2D
     *   and 3D scenes alike. In a 2D scene world Y grows downward, so `y = 0`
     *   gives the largest world Y in view and `y = 1` the smallest.
     * - `z` is the distance from the camera's position along the way it
     *   faces, in world units.
     *
     * Values below `0` or above `1` lie outside the view, so `x = 1.1` is
     * just past the right edge. The result follows the camera's position,
     * rotation, projection and {@see Camera::$aspect} at the moment you call
     * it, including a {@see CameraRig} shake.
     *
     * With a perspective camera the view widens with distance, so pick `z`
     * as the distance to the objects you are placing. With an orthographic
     * camera `x` and `y` give the same world X and Y at any distance. In a
     * 2D scene the play plane is at Z `0`: for a camera at Z `-10`, use
     * `z = 10` to land on it.
     *
     * Use it to spawn objects at the edge of the screen on any window shape,
     * keep objects inside the view, or place things at a share of the view.
     *
     * ```php
     * // Move $enemy, a GameObject, just past the right edge of the main
     * // camera's view, halfway up, on the 2D play plane.
     * $camera = Camera::getMain();
     * if ($camera !== null) {
     *     $distance = abs($camera->transform->position->z);
     *     $edge = $camera->viewportToWorldPoint(new Vector3(1.0, 0.5, $distance));
     *     $enemy->transform->position = new Vector3($edge->x + 1.0, $edge->y, 0.0);
     * }
     * ```
     *
     * @param Vector3 $point The viewport point: x and y from 0 to 1 across the
     *     view, z the distance from the camera in world units.
     * @return Vector3 The world point at that place in the view.
     * @throws LengaRuntimeException When the camera is no longer in a running game,
     *     or the game has no area to draw into.
     */
    public function viewportToWorldPoint(Vector3 $point): Vector3
    {
        $world = NativeEngine::call(
            'camera_viewport_to_world_point',
            $this->componentId,
            $point->x,
            $point->y,
            $point->z,
        );
        if (!\is_array($world)) {
            throw new LengaRuntimeException(
                'Camera::viewportToWorldPoint() needs a Camera that is in the running game and a game window with an area to draw into.',
            );
        }

        return new Vector3(
            (float) ($world['x'] ?? 0.0),
            (float) ($world['y'] ?? 0.0),
            (float) ($world['z'] ?? 0.0),
        );
    }

    /**
     * @return array{
     *     primary?: bool,
     *     projection?: string,
     *     fieldOfView?: float,
     *     orthographicSize?: float,
     *     nearClipPlane?: float,
     *     farClipPlane?: float,
     *     enabled?: bool
     * }
     */
    private function getState(): array
    {
        /** @var array{
         *     primary?: bool,
         *     projection?: string,
         *     fieldOfView?: float,
         *     orthographicSize?: float,
         *     nearClipPlane?: float,
         *     farClipPlane?: float,
         *     enabled?: bool
         * } $state
         */
        $state = NativeEngine::call('camera_get_state', $this->componentId);

        return \is_array($state) ? $state : [];
    }
}
