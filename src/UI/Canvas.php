<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

use Lenga\Engine\Core\NativeEngine;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Enumerations\CanvasRenderMode;
use Lenga\Engine\Enumerations\CanvasScaleMode;
use Lenga\Engine\Enumerations\NavigationWrap;
use RuntimeException;

/**
 * A container for UI elements such as HUDs, menus and overlays.
 *
 * Canvases are created in the editor or with {@see \Lenga\Engine\SceneManagement\Scene::createCanvas()}.
 * Get one with {@see \Lenga\Engine\SceneManagement\Scene::findCanvas()} or by assigning it
 * to a typed public field of your Behaviour in the Inspector, then find its
 * elements by name:
 *
 * ```php
 * $hud = Scene::getActive()?->findCanvas('HUD');
 * $scoreLabel = $hud?->findTextByName('Score Label');
 * ```
 *
 * A canvas covers the whole game window. {@see Canvas::$scaleMode} decides how
 * large its elements are drawn. By default the canvas compares the window with
 * {@see Canvas::$referenceResolution} and grows or shrinks every element with
 * the window. The canvas also tracks the selected element used for keyboard
 * and gamepad navigation.
 */
final class Canvas
{
    /**
     * The game viewport in canvas units, or null before a valid viewport is available.
     * Read again after a resize or scaling change. Hidden canvases retain their layout.
     */
    public ?VisibleCanvasRect $visibleRect {
        get {
            $area = $this->getState()['visibleRect'] ?? null;
            return $area === null ? null : new VisibleCanvasRect(...$area);
        }
    }

    /**
     * @internal
     * @param string $nameValue The canvas name.
     * @param int $canvasId The engine ID of the canvas.
     */
    public function __construct(
        private string $nameValue,
        private readonly int $canvasId,
    ) {
    }

    /** The canvas name, as shown in the Hierarchy. */
    public string $name {
        get {
            $this->nameValue = (string) ($this->getState()['name'] ?? $this->nameValue);
            return $this->nameValue;
        }
    }

    /** Whether the canvas is active. Defaults to `true`. */
    public bool $enabled {
        get {
            return (bool) ($this->getState()['enabled'] ?? true);
        }

        set(bool $value) {
            NativeEngine::call('ui_canvas_set_enabled', $this->canvasId, $value);
        }
    }

    /**
     * Whether the canvas and its elements are drawn. Use it to show and hide whole menus.
     *
     * Defaults to `true`.
     */
    public bool $visible {
        get {
            return (bool) ($this->getState()['visible'] ?? true);
        }

        set(bool $value) {
            NativeEngine::call('ui_canvas_set_visible', $this->canvasId, $value);
        }
    }

    /** Draw order among canvases. Canvases with a higher value are drawn on top. Defaults to `0`. */
    public int $sortOrder {
        get {
            return (int) ($this->getState()['sortOrder'] ?? 0);
        }

        set(int $value) {
            NativeEngine::call('ui_canvas_set_sort_order', $this->canvasId, $value);
        }
    }

    /**
     * How the canvas is placed: as an overlay on the screen, in front of a camera, or in the world.
     *
     * Defaults to {@see CanvasRenderMode::ScreenSpaceOverlay}.
     */
    public CanvasRenderMode $renderMode {
        get {
            $value = (string) ($this->getState()['renderMode'] ?? CanvasRenderMode::ScreenSpaceOverlay->value);
            return CanvasRenderMode::tryFrom($value) ?? CanvasRenderMode::ScreenSpaceOverlay;
        }

        set(CanvasRenderMode $value) {
            NativeEngine::call('ui_canvas_set_render_mode', $this->canvasId, $value->value);
        }
    }

    /**
     * How the canvas fits its layout to the screen.
     *
     * In both modes the canvas covers the whole screen.
     * With {@see CanvasScaleMode::ScaleWithScreenSize} elements grow or shrink with the
     * screen, compared with {@see Canvas::$referenceResolution}.
     * With {@see CanvasScaleMode::ConstantPixelSize} elements keep their size, so a
     * larger screen shows more room around them. Defaults to {@see CanvasScaleMode::ScaleWithScreenSize}.
     */
    public CanvasScaleMode $scaleMode {
        get {
            $value = (string) ($this->getState()['scaleMode'] ?? CanvasScaleMode::ScaleWithScreenSize->value);
            return CanvasScaleMode::tryFrom($value) ?? CanvasScaleMode::ScaleWithScreenSize;
        }

        set(CanvasScaleMode $value) {
            NativeEngine::call('ui_canvas_set_scale_mode', $this->canvasId, $value->value);
        }
    }

    /**
     * The screen size, in pixels, you design the canvas layout for.
     *
     * Used when {@see Canvas::$scaleMode} is {@see CanvasScaleMode::ScaleWithScreenSize}.
     * Set it to the window size you lay your UI out at. On a screen of that size one
     * layout unit is one pixel. On a larger or smaller screen every element is drawn
     * larger or smaller by the same amount, set by {@see Canvas::$matchWidthOrHeight}.
     *
     * The canvas always covers the whole screen. On a screen of another shape, such as
     * an ultrawide monitor or a 4:3 window, the canvas is wider or taller than this
     * resolution: elements anchored to the edges stay at the edges, and stretched
     * elements grow or shrink to fill the space. For example, with `(1280, 720)` and a
     * match of `1.0`, a 3440 x 1440 window draws elements at twice their size on a canvas
     * 1720 x 720 units in size.
     *
     * Each axis is at least `1`; an axis set to `INF` or `NAN` keeps its value. Defaults to `(1280, 720)`.
     */
    public Vector2 $referenceResolution {
        get {
            $value = $this->getState()['referenceResolution'] ?? [];

            return new Vector2(
                (float) ($value['x'] ?? 1280.0),
                (float) ($value['y'] ?? 720.0),
            );
        }

        set(Vector2 $value) {
            NativeEngine::call('ui_canvas_set_reference_resolution', $this->canvasId, $value->x, $value->y);
        }
    }

    /**
     * Whether the canvas scales with the screen width (0), the screen height (1), or a blend of both.
     *
     * Used when {@see Canvas::$scaleMode} is {@see CanvasScaleMode::ScaleWithScreenSize}.
     * At `0` elements grow and shrink with the screen width, so the canvas is always as wide
     * as {@see Canvas::$referenceResolution} and its height follows the screen shape. At `1`
     * they follow the screen height and the canvas width follows the screen shape. Use `1`
     * for landscape games played on windows of many widths, and `0` for portrait games.
     *
     * Values between blend the width and height scales evenly by ratio: at `0.5`, a screen
     * twice the reference width and half its height draws elements at their reference size.
     * Values are clamped to 0 to 1, and `INF` or `NAN` keeps the value. Defaults to `0.0`.
     */
    public float $matchWidthOrHeight {
        get {
            return (float) ($this->getState()['matchWidthOrHeight'] ?? 0.0);
        }

        set(float $value) {
            NativeEngine::call('ui_canvas_set_match_width_or_height', $this->canvasId, $value);
        }
    }

    /**
     * How large one layout unit is on screen, measured like the game window's size. On a high-density
     * screen each of those units spans several pixels. Use `2.0` to draw every element at twice its size.
     *
     * Used when {@see Canvas::$scaleMode} is {@see CanvasScaleMode::ConstantPixelSize}.
     * Values below `0.01` are read as `0.01`, and `INF` or `NAN` keeps the value. Defaults to `1.0`.
     */
    public float $scaleFactor {
        get {
            return (float) ($this->getState()['scaleFactor'] ?? 1.0);
        }

        set(float $value) {
            NativeEngine::call('ui_canvas_set_scale_factor', $this->canvasId, $value);
        }
    }

    /**
     * What keyboard and gamepad navigation does when the player presses a direction and no element lies that way.
     *
     * With {@see NavigationWrap::Wrap} the selection moves to the far end: pressing Down on the last button of a
     * menu selects the first, and pressing Up on the first selects the last. Up and Down stay in the same column,
     * and Left and Right in the same row, so a grid wraps within its column or row. With {@see NavigationWrap::Stop}
     * the selection stays where it is.
     *
     * A Slider keeps using Left and Right to change its value. A Button can choose its own behaviour with
     * {@see Button::$navigationWrap}. Defaults to {@see NavigationWrap::Wrap}.
     *
     * ```php
     * // A settings list that stops at its first and last row.
     * $settings->navigationWrap = NavigationWrap::Stop;
     * ```
     */
    public NavigationWrap $navigationWrap {
        get {
            $value = (string) ($this->getState()['navigationWrap'] ?? NavigationWrap::Wrap->value);
            return NavigationWrap::tryFrom($value) ?? NavigationWrap::Wrap;
        }

        set(NavigationWrap $value) {
            NativeEngine::call('ui_canvas_set_navigation_wrap', $this->canvasId, $value->value);
        }
    }

    /**
     * Returns the canvas's runtime ID.
     *
     * Most scripts do not need it; use canvas references and names for normal UI work.
     */
    public function getId(): int
    {
        return $this->canvasId;
    }

    /**
     * Creates a layout container without a graphic or input target.
     *
     * @param string $name The name of the new container.
     * @param UIElement|null $parent Parent on this canvas, or null for the canvas root.
     * @throws RuntimeException When the container cannot be created.
     */
    public function createEmpty(string $name, ?UIElement $parent = null): EmptyElement
    {
        $data = NativeEngine::call('ui_canvas_create_empty', $this->canvasId, $name, $parent?->getId());
        if (!\is_array($data) || ($data['type'] ?? null) !== 'Empty') {
            throw new RuntimeException("Failed to create empty UI element '{$name}'.");
        }

        $element = UIElement::fromNativeLookupData($data);
        if (!$element instanceof EmptyElement) {
            throw new RuntimeException("Native UI element '{$name}' was not returned as Empty.");
        }

        return $element;
    }

    /**
     * Creates a Text element on this canvas.
     *
     * @param string $name The name of the new element.
     * @param UIElement|null $parent The element to create it under, or null to place it directly on the canvas.
     * @throws RuntimeException When the element cannot be created.
     */
    public function createText(string $name, ?UIElement $parent = null): Text
    {
        /** @var array{id?: int, name?: string, type?: string, canvasId?: int|null}|false $data */
        $data = NativeEngine::call('ui_canvas_create_text', $this->canvasId, $name, $parent?->getId());
        if (!\is_array($data)) {
            throw new RuntimeException("Failed to create UI Text element '{$name}'.");
        }

        $element = UIElement::fromNativeLookupData($data);
        if (!$element instanceof Text) {
            throw new RuntimeException("Native UI element '{$name}' was not returned as Text.");
        }

        return $element;
    }

    /**
     * Creates a Image element on this canvas.
     *
     * @param string $name The name of the new element.
     * @param UIElement|null $parent The element to create it under, or null to place it directly on the canvas.
     * @throws RuntimeException When the element cannot be created.
     */
    public function createImage(string $name, ?UIElement $parent = null): Image
    {
        /** @var array{id?: int, name?: string, type?: string, canvasId?: int|null}|false $data */
        $data = NativeEngine::call('ui_canvas_create_image', $this->canvasId, $name, $parent?->getId());
        if (!\is_array($data)) {
            throw new RuntimeException("Failed to create UI Image element '{$name}'.");
        }

        $element = UIElement::fromNativeLookupData($data);
        if (!$element instanceof Image) {
            throw new RuntimeException("Native UI element '{$name}' was not returned as Image.");
        }

        return $element;
    }

    /**
     * Creates a Button element on this canvas.
     *
     * @param string $name The name of the new element.
     * @param UIElement|null $parent The element to create it under, or null to place it directly on the canvas.
     * @throws RuntimeException When the element cannot be created.
     */
    public function createButton(string $name, ?UIElement $parent = null): Button
    {
        /** @var array{id?: int, name?: string, type?: string, canvasId?: int|null}|false $data */
        $data = NativeEngine::call('ui_canvas_create_button', $this->canvasId, $name, $parent?->getId());
        if (!\is_array($data)) {
            throw new RuntimeException("Failed to create UI Button element '{$name}'.");
        }

        $element = UIElement::fromNativeLookupData($data);
        if (!$element instanceof Button) {
            throw new RuntimeException("Native UI element '{$name}' was not returned as Button.");
        }

        return $element;
    }

    /**
     * Creates a {@see Toggle} on this canvas.
     *
     * @param string $name The name of the new element. The toggle's label starts as this name.
     * @param UIElement|null $parent The element to create it under, or null to place it directly on the canvas.
     * @throws RuntimeException When the element cannot be created.
     */
    public function createToggle(string $name, ?UIElement $parent = null): Toggle
    {
        /** @var array{id?: int, name?: string, type?: string, canvasId?: int|null}|false $data */
        $data = NativeEngine::call('ui_canvas_create_toggle', $this->canvasId, $name, $parent?->getId());
        if (!\is_array($data)) {
            throw new RuntimeException("Failed to create UI Toggle element '{$name}'.");
        }

        $element = UIElement::fromNativeLookupData($data);
        if (!$element instanceof Toggle) {
            throw new RuntimeException("Native UI element '{$name}' was not returned as Toggle.");
        }

        return $element;
    }

    /**
     * Creates a Slider element on this canvas.
     *
     * @param string $name The name of the new element.
     * @param UIElement|null $parent The element to create it under, or null to place it directly on the canvas.
     * @throws RuntimeException When the element cannot be created.
     */
    public function createSlider(string $name, ?UIElement $parent = null): Slider
    {
        /** @var array{id?: int, name?: string, type?: string, canvasId?: int|null}|false $data */
        $data = NativeEngine::call('ui_canvas_create_slider', $this->canvasId, $name, $parent?->getId());
        if (!\is_array($data)) {
            throw new RuntimeException("Failed to create UI Slider element '{$name}'.");
        }

        $element = UIElement::fromNativeLookupData($data);
        if (!$element instanceof Slider) {
            throw new RuntimeException("Native UI element '{$name}' was not returned as Slider.");
        }

        return $element;
    }

    /**
     * Creates an {@see InputField} on this canvas.
     *
     * The new field has an empty placeholder; set {@see InputField::$placeholder}
     * to show a hint.
     *
     * @param string $name The name of the new element.
     * @param UIElement|null $parent The element to create it under, or null to place it directly on the canvas.
     * @throws RuntimeException When the element cannot be created.
     */
    public function createInputField(string $name, ?UIElement $parent = null): InputField
    {
        /** @var array{id?: int, name?: string, type?: string, canvasId?: int|null}|false $data */
        $data = NativeEngine::call('ui_canvas_create_input_field', $this->canvasId, $name, $parent?->getId());
        if (!\is_array($data)) {
            throw new RuntimeException("Failed to create UI InputField element '{$name}'.");
        }

        $element = UIElement::fromNativeLookupData($data);
        if (!$element instanceof InputField) {
            throw new RuntimeException("Native UI element '{$name}' was not returned as InputField.");
        }

        return $element;
    }

    /**
     * Returns the elements placed directly on the canvas, without their children.
     *
     * @return list<UIElement> The top-level elements, or an empty list when the canvas has none.
     */
    public function getRootElements(): array
    {
        /** @var list<array{id?: int, name?: string, type?: string, canvasId?: int|null}>|false $data */
        $data = NativeEngine::call('ui_canvas_get_root_elements', $this->canvasId);
        if (!\is_array($data)) {
            return [];
        }

        return array_values(array_map(
            static fn (array $item): UIElement => UIElement::fromNativeLookupData($item),
            $data,
        ));
    }

    /**
     * Returns the first element on this canvas with the given name, or null when there is none.
     *
     * The search covers every element on the canvas, including children. Call
     * it once, for example in `start()`, and keep the result.
     *
     * @param string $name The element name, as shown in the Hierarchy. The match is exact and case-sensitive.
     */
    public function findElementByName(string $name): ?UIElement
    {
        foreach ($this->getRootElements() as $element) {
            if ($element->name === $name) {
                return $element;
            }

            $match = $element->findDescendantByName($name);
            if ($match instanceof UIElement) {
                return $match;
            }
        }

        return null;
    }

    /**
     * Returns the first Text on this canvas with the given name, or null when there is none.
     *
     * Works like {@see Canvas::findElementByName()} and returns null when the
     * first element with that name is a different type.
     *
     * @param string $name The element name. The match is exact and case-sensitive.
     */
    public function findTextByName(string $name): ?Text
    {
        $element = $this->findElementByName($name);
        return $element instanceof Text ? $element : null;
    }

    /**
     * Returns the first Button on this canvas with the given name, or null when there is none.
     *
     * Works like {@see Canvas::findElementByName()} and returns null when the
     * first element with that name is a different type.
     *
     * @param string $name The element name. The match is exact and case-sensitive.
     */
    public function findButtonByName(string $name): ?Button
    {
        $element = $this->findElementByName($name);
        return $element instanceof Button ? $element : null;
    }

    /**
     * Returns the first {@see Toggle} on this canvas with the given name, or null when there is none.
     *
     * Works like {@see Canvas::findElementByName()} and returns null when the
     * first element with that name is a different type.
     *
     * @param string $name The element name. The match is exact and case-sensitive.
     */
    public function findToggleByName(string $name): ?Toggle
    {
        $element = $this->findElementByName($name);
        return $element instanceof Toggle ? $element : null;
    }

    /**
     * Returns the first Slider on this canvas with the given name, or null when there is none.
     *
     * Works like {@see Canvas::findElementByName()} and returns null when the
     * first element with that name is a different type.
     *
     * @param string $name The element name. The match is exact and case-sensitive.
     */
    public function findSliderByName(string $name): ?Slider
    {
        $element = $this->findElementByName($name);
        return $element instanceof Slider ? $element : null;
    }

    /**
     * Returns the first {@see InputField} with the given name on this canvas, or null when none matches.
     *
     * The search covers every element on the canvas, at any depth. Looking the
     * same field up again returns the same object, so listeners added to its
     * Signals stay.
     *
     * @param string $name The element name. The match is exact and case-sensitive.
     */
    public function findInputFieldByName(string $name): ?InputField
    {
        $element = $this->findElementByName($name);
        return $element instanceof InputField ? $element : null;
    }

    /**
     * Returns the element that has keyboard and gamepad focus on this canvas, or null when nothing is selected.
     */
    public function getSelectedElement(): ?UIElement
    {
        /** @var array{id?: int, name?: string, type?: string, canvasId?: int|null}|null|false $data */
        $data = NativeEngine::call('ui_canvas_get_selected_element', $this->canvasId);

        return \is_array($data) ? UIElement::fromNativeLookupData($data) : null;
    }

    /**
     * Returns the element set as **First Selected** for this canvas in the Inspector, or null when none is set.
     *
     * Select it when a menu opens so keyboard and gamepad players start on the right button:
     *
     * ```php
     * $first = $menu->getFirstSelectedElement();
     * if ($first !== null) {
     *     $menu->selectElement($first);
     * }
     * ```
     */
    public function getFirstSelectedElement(): ?UIElement
    {
        $data = $this->getState()['firstSelectedElement'] ?? null;

        return \is_array($data) ? UIElement::fromNativeLookupData($data) : null;
    }

    /**
     * Makes an element the selected element of this canvas, giving it keyboard and gamepad focus.
     *
     * The previous selection loses focus, and {@see \Lenga\Engine\Core\EventBus::UI_SELECTION_CHANGED}
     * is emitted when the selection changes.
     *
     * @param UIElement $element The element to select.
     * @param bool $viaPointer Whether the selection came from the pointer. It is passed on as `viaPointer` in the event payload.
     * @return bool Whether the canvas and element were found.
     */
    public function selectElement(UIElement $element, bool $viaPointer = false): bool
    {
        return NativeEngine::call('ui_canvas_select_element', $this->canvasId, $element->getId(), $viaPointer);
    }

    /**
     * Removes the selection from this canvas, so no element has keyboard and gamepad focus.
     *
     * @return bool Whether the canvas was found.
     */
    public function clearSelection(): bool
    {
        return NativeEngine::call('ui_canvas_clear_selection', $this->canvasId);
    }

    /**
     * Clicks the selected element, as if the player pressed it. Does nothing when nothing is selected.
     *
     * @return bool Whether the canvas was found.
     */
    public function submitSelected(): bool
    {
        return NativeEngine::call('ui_canvas_submit_selected', $this->canvasId);
    }

    /**
     * Returns the canvas described by a canvas lookup array, such as the `canvas`
     * entry of an {@see \Lenga\Engine\Core\EventBus::UI_SELECTION_CHANGED} payload.
     *
     * @param array{id?: int, name?: string} $data The lookup array.
     * @throws RuntimeException When the array has no valid `id`.
     */
    public static function fromNativeLookupData(array $data): self
    {
        $id = (int) ($data['id'] ?? 0);
        if ($id <= 0) {
            throw new RuntimeException('Invalid native Canvas lookup data received.');
        }

        return new self(
            (string) ($data['name'] ?? 'Canvas'),
            $id,
        );
    }

    /**
     * Finds a canvas in the active scene by the ID the scene file stores for it.
     *
     * Returns null when no canvas has that ID.
     *
     * @param string $sceneCanvasId The canvas's ID in the scene file.
     */
    public static function findBySceneId(string $sceneCanvasId): ?self
    {
        /** @var array{id?: int, name?: string}|false $data */
        $data = NativeEngine::call('ui_canvas_find_by_scene_id', $sceneCanvasId);
        if (!\is_array($data)) {
            return null;
        }

        return self::fromNativeLookupData($data);
    }

    /**
     * @internal
     * @param array<string, mixed> $data A canvas reference saved with a Behaviour field.
     */
    public static function fromSerializedReference(array $data): ?self
    {
        $sceneCanvasId = isset($data['canvasId']) && \is_string($data['canvasId'])
            ? $data['canvasId']
            : '';
        if ($sceneCanvasId !== '') {
            $canvas = self::findBySceneId($sceneCanvasId);
            if ($canvas !== null) {
                return $canvas;
            }
        }

        $instanceId = isset($data['instanceId']) && \is_int($data['instanceId'])
            ? $data['instanceId']
            : null;
        if ($instanceId !== null && $instanceId > 0) {
            return self::fromNativeLookupData([
                'id' => $instanceId,
                'name' => isset($data['name']) && \is_string($data['name']) ? $data['name'] : 'Canvas',
            ]);
        }

        return null;
    }

    /**
     * @return array{
     *     id?: int,
     *     name?: string,
     *     enabled?: bool,
     *     visible?: bool,
     *     sortOrder?: int,
     *     renderMode?: string,
     *     scaleMode?: string,
     *     referenceResolution?: array{x?: float, y?: float},
     *     matchWidthOrHeight?: float,
     *     scaleFactor?: float,
     *     navigationWrap?: string,
     *     visibleRect?: array{x: float, y: float, width: float, height: float, screenX: float, screenY: float, scale: float}|null
     * }
     */
    private function getState(): array
    {
        /** @var array{
         *     id?: int,
         *     name?: string,
         *     enabled?: bool,
         *     visible?: bool,
         *     sortOrder?: int,
         *     renderMode?: string,
         *     scaleMode?: string,
         *     referenceResolution?: array{x?: float, y?: float},
         *     matchWidthOrHeight?: float,
         *     scaleFactor?: float,
         *     navigationWrap?: string,
         *     visibleRect?: array{x: float, y: float, width: float, height: float, screenX: float, screenY: float, scale: float}|null
         * }|false $state
         */
        $state = NativeEngine::call('ui_canvas_get_state', $this->canvasId);
        if (!\is_array($state)) {
            throw new RuntimeException("Failed to resolve native Canvas '{$this->nameValue}'.");
        }

        return $state;
    }
}
