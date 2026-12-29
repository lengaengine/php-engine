# Changelog

All notable changes to `lenga/engine` will be documented in this file.

## Unreleased

### Added

- Set `SpriteRenderer::$fixedSize` to `true` to keep every animation frame at the sprite's width and height. By default, larger frames now draw larger and smaller frames draw smaller. Tiled sprites and colliders keep their dimensions.
- `Application::getPlatform()` returns the `RuntimePlatform` the game runs on, and `RenderingSettings::getColorSpace()` the project's colour space there.
- `DirectionalLight` shadows are drawn in cascades. `$shadowDepthBias` and `$shadowNormalBias` set the shadow bias in shadow-map texels, and `$softShadows` softens shadow edges. The cascades are project settings, set in Project Settings > Player > Shadows. `RenderingSettings::getShadowCascadeCount()` returns a `ShadowCascadeCount` (`One`, `Two` or `Four`, in `Lenga\Engine\Enumerations`); `getShadowCascadeSplits()` (four cascades), `getShadowCascade2Split()` (two cascades) and `getShadowCascadeBlend()` return where the cascades begin and how they blend, and `getShadowResolution()` the size of the shadow map.
- `Image::$scaleMode` and the `ImageScaleMode` enum choose how an Image fits its sprite into its rectangle. `ImageScaleMode::Stretch`, the default, fills the rectangle with the whole sprite, as every Image did before. `ImageScaleMode::Fit` shows the whole sprite at its own shape, centred, with empty space on two sides. `ImageScaleMode::Cover` fills the rectangle at the sprite's own shape, centred, and cuts off the sprite's edges on two sides; use it for full-screen backgrounds. Scenes saved without a scale mode load as Stretch.

### Changed

- A material assigned to a 2D renderer through `Renderer::$material` or `Renderer::$materials` draws with its Surface Options, including its blending. Sprite, shape, line, trail and tilemap renderers draw Additive, Premultiply and Multiply materials with that blending, and an Additive material's glow feeds bloom. Before, 2D renderers took only their material's colour and always drew with alpha blending.
- 2D renderers with the default sprite material write the target's alpha as URP's sprite shader does: coverage plus what is behind it times one minus the coverage. Colour is unchanged.
- Under a 3D or perspective camera, 2D renderers with the default sprite material no longer write depth and draw both faces, as URP's default sprite material does.
- A Trail Renderer's material slots are saved with its scene or prefab. Under a 3D camera a trail no longer draws each quad twice, so a half-transparent trail no longer looks twice as opaque.

### Changed

- Keyboard and gamepad navigation wraps around by default. Pressing Down on the last element of a menu selects the first, and pressing Up on the first selects the last; Left and Right wrap along a row in the same way. Up and Down stay in the same column, and Left and Right in the same row, when it holds other elements. A canvas saved before this setting existed wraps too. Set `Canvas::$navigationWrap` to `NavigationWrap::Stop`, or Navigation Wrap to Stop in the canvas's Inspector, to keep the selection at the end of a list as before. A Slider still uses Left and Right to change its value, and a Button with Explicit navigation keeps its targets and does not wrap.

### Added

- `Canvas::$navigationWrap` chooses what keyboard and gamepad navigation does when nothing lies in the pressed direction: `NavigationWrap::Wrap` (the default) moves to the far end of the column or row, and `NavigationWrap::Stop` stays. `Button::$navigationWrap` lets one button choose its own with `ButtonNavigationWrap::Wrap` or `ButtonNavigationWrap::Stop`; `ButtonNavigationWrap::Inherit`, the default, follows its canvas. Both are in `Lenga\Engine\Enumerations` and in the Inspector as Navigation Wrap.

- `LineRenderer2D` draws a line through any number of points. Scripts set the points with `LineRenderer2D::$positions`, `setPositions()` (every point in one call, for lines that change shape each frame) and `setPosition()`, and read `positionCount`. Corners are mitred; a corner tighter than 60 degrees is cut flat.
- `LineRenderer2D::$useWorldSpace`, `$startWidth`, `$endWidth`, `$startColor` and `$endColor`. Width and colour blend from the first point to the last. With `useWorldSpace` the points are world positions and the GameObject's Transform does not move them.
- `LineRenderer2D::$texturePath`, `$textureMode` and `$textureOffset`. The `LineTextureMode` enum in `Lenga\Engine\Enumerations` has `Stretch`, which draws the texture once from end to end and clamps at its edges, and `Tile`, which repeats it along the line in proportion to the line's width. Changing `textureOffset` every frame scrolls the texture.

### Changed

- A LineRenderer2D saves its points as `positions` and its width as `startWidth` and `endWidth`. Scenes and prefabs with `start`, `end` and `thickness` load into the new fields and draw as before; they are saved with the new fields.
- The Scene view selects a LineRenderer2D by the line it draws, so clicking beside a diagonal or bent line no longer selects it. The faint outline the Scene view drew around a LineRenderer2D is gone; it draws the line as the game does.
- A LineRenderer2D with more than two points is lit at the centre of its bounds. A two-point line is lit at its midpoint, as before.

### Changed

- The look properties of `Text` read the values the text is drawn with: its own value when it sets one, otherwise its Text Style's, the styles that style is based on, then the project's Default Text Style. This covers `$fontPath`, `$useSdf`, `$fontSize`, `$color`, `$letterSpacing`, `$bold`, `$italic`, `$underline`, `$letterCase`, `$sdfOutlineWidth`, `$sdfSoftness`, `$verticalAlignment`, `getOutlineTint()`, `getOutlineColor()` and `getOutlineDistance()`, and `measure()` and the measured sizes use them too. Assigning one of these properties makes that value the text's own, over its style.
- A `Text` made with `Canvas::createText()` sets none of its look itself, so it takes the project's Default Text Style when Project Settings names one. With no Default Text Style it looks as before. A Text saved in a scene before Text Styles existed keeps every value it had.

### Added

- `Text::$stylePath` assigns a Text Style asset (`.text-style.json`) that gives many labels one look: font, size, colour, letter spacing, bold, italic, underline, letter case, outline, SDF settings, a minimum screen size and vertical alignment. Assigning a style replaces the values the text set itself. `Text::revertToStyle()` gives every value the text set itself back to its style.
- `Text::$verticalAlignment` places the block of lines at the top, in the middle or at the bottom of the text's rect, with the new `TextVerticalAlignment` enum. A Text Style can set it, like the other look properties. `TextVerticalAlignment::Top`, the default, is where text has always been drawn.
- `Text::$minimumScreenSize` keeps small text readable in a small window: the text is drawn and measured at no less than this many screen pixels after the canvas scales it. `0.0`, the default, lets it scale freely.

### Changed

- `DirectionalLight::$shadowBias` and `DirectionalLight::$shadowProjectionSize` are deprecated. Both are removed in 0.13.0. The cascades cover the camera's view up to the Shadow Distance in place of a fixed shadow area, so `$shadowProjectionSize` reads and sets `$shadowDistance`: a script that widens the shadow area makes shadows reach that far from the camera. The bias is measured in shadow-map texels now, so `$shadowBias` reads `$shadowDepthBias` and a value set on it is not used.
- A new `DirectionalLight` has a `$shadowStrength` of `1.0` and a `$shadowDistance` of `50.0`. Lights in scenes and prefabs saved before keep their strength, and their shadows reach at least as far as before. `$shadowDistance` sets how far from the camera shadows are drawn; a script that sets it lower than the distance it needs loses shadows beyond it.

## 0.11.0

### Removed

- `Renderer` no longer calls the per-type `<renderer>_set_material_path`, `<renderer>_set_material_paths` and `<renderer>_set_color` native functions to assign materials, and no longer throws a `LogicException` for several material assets; it uses the renderer material bridge. The engine keeps `<renderer>_set_material_path` and `<renderer>_set_color` for scripts that call them.
- Removed `Scene::getBackdropLayers()`, `Scene::getBackdropLayer()`, `Scene::getBackdropLayerCount()` and the `BackdropLayer` class. The engine no longer has backdrop layers: since scene format 3 each saved layer is a sprite in the scene, a GameObject named "Backdrop N" under the main camera or the Backdrops root. Scripts that read or moved backdrop layers stop working; move those GameObjects instead.

### Changed

- A Behaviour whose scene or prefab holds a value under a name its class no longer saves takes that value into the property whose `#[FormerlySerializedAs]` names it, when one does. The game logs no warning for that value. A value under a name that is neither saved by the class nor a former name of a saved property is still logged as a warning and not used.
- `InputField::$placeholderColor` defaults to a muted grey-blue, `Color::fromRGBA(132, 140, 154)`, instead of `Color::fromRGBA(148, 160, 178)`, so an empty field no longer looks filled in. A field whose placeholder colour is set, in a script or stored in its scene, keeps it.
- Looking up a UI element returns the same object every time until the engine destroys the element: `Canvas::findElementByName()`, `Canvas::getRootElements()`, `UIElement::getChildren()`, `UIElement::findBySceneId()`, the `create*()` methods and serialized UI references all give the one object that stands for the element. Before, each lookup made a new object, so `===` between two lookups was false. Listeners added to an element's Signals stay with it however it is looked up.
- An exception that script code does not catch no longer ends the game. The engine logs it with its class, message, file, line and trace, and carries on with the next callback. A Behaviour whose `update()` throws is called again on the next frame, and its coroutines still run that frame. A Behaviour whose `awake()` or `start()` throws still gets Update. A coroutine whose code throws ends, and the Behaviour's other coroutines carry on. A Behaviour's coroutines are stopped and its Signals released even when its `onDestroy()` throws.
- `Signal::dispatch()` and `EventBus::dispatch()` run every listener even when one throws: the exception is logged and the next listener runs. Before, the exception left `dispatch()` (or `emit()`), and later listeners did not run.
- `AudioMixer::transitionToPreset()` now sweeps the cutoff of low-pass and high-pass effects over the transition time, alongside channel volume, pitch and pan. Other effect settings still switch when the transition starts. The method's description lists which values blend.
- `Material` follows the engine's Unity URP material model. Its fields are those of a version 2 material file.
- `Material::$shaderMode` holds the shader as a `MaterialShaderMode` enum and `Material::$secondaryUv` the detail UV set as a `MaterialUvSet` enum, both in `Lenga\Engine\Enumerations`. `Material::$shader` and `Material::$secondaryUvSet` are deprecated. They read and write the same values as their names, `'Lit'`, `'Unlit'`, `'UV0'` and `'UV1'`, as before, and also accept the enum cases; any other string throws an `InvalidArgumentException` as before. The constants `Material::SHADER_LIT`, `SHADER_UNLIT`, `UV0` and `UV1` are deprecated and hold the same strings as before. The constructor's `shader` and `secondaryUvSet` parameters take the enum cases or the names.
- `Material::$renderingMode`, its constructor parameter and the `RENDERING_*` constants are deprecated. Assigning a Rendering Mode sets the Surface Options as the engine converts a version 1 material file: Opaque is Opaque; Cutout is Opaque with Alpha Clipping at 0.5; Fade is Transparent with Alpha blending; Transparent is Transparent with Premultiply blending. Reading it gives the mode the Surface Options correspond to, and Transparent for Additive and Multiply blending.
- `Material::$emission` and its constructor parameter are deprecated. Assigning a value converts it once, as the engine converts a version 1 material file once when it reads it: a value above 0 turns Emission on with the opaque base colour at log2(value) stops as the Emission Color and the base texture as the Emission Map; 0 turns Emission off. Reading it gives 0 when Emission is off and 2^intensity of the Emission Color when it is on.
- `Material` serializes as a version number, its asset path and its material file document. Data serialized by earlier versions still unserializes; its `renderingMode` and `emission` convert as the deprecated properties convert them, and its base colour counts as custom, as before.
- A `Material` assigned to a renderer draws with every field it has, through the engine's renderer material bridge (`renderer_get_materials`, `renderer_set_materials`, `renderer_set_material`). A material with an asset path draws its asset with the fields a script set over it, or every field when it was read with its values; a script-made material draws with all of its fields; a material that sets nothing but its base colour leaves the slot to the renderer's default material in that colour, as `Material::fromColor()` did. Before, only the asset path and base colour reached the renderer.
- `Component::$gameObject`, `Component::$type`, `Component::$enabled`, `Behaviour::$gameObject`, `Behaviour::$transform` and `Behaviour::$enabled` carry `#[HideInInspector]`. The editor reads the properties a class inherits, and these accessors are runtime handles: the Inspector draws no field for them and a scene saves no value for them.
- `Renderer::$materials` reads every slot with the values it draws with, including its Surface Options and Emission, and assigning sets every slot. Assigning a field of a Material read from or assigned to a renderer changes its slot; before, only `assetPath` and `baseColor` did. `Renderer::$material` sets the first slot and leaves the others, as the native bridge did before.

### Added

- `Application::getVersion()` returns the game's Version from Project Settings as it was when the game started. Use it in menus or diagnostics to identify the running game build.
- `Random::colorHsv()` returns a random color from hue, saturation, brightness and opacity ranges. Use `Random::colorHsv(saturationMin: 80.0, valueMin: 70.0)` for a vivid opaque color, or `Color::fromHsv()` to choose the values directly.
- `Canvas::$scaleMode` and `Canvas::$scaleFactor` choose how a canvas fits the screen. `CanvasScaleMode::ScaleWithScreenSize` lays the canvas out at its Reference size and scales it to the game window. `CanvasScaleMode::ConstantPixelSize` keeps every element the same size, measured like the game window, drawn larger or smaller by `$scaleFactor` (at least `0.01`). Setting `INF` or `NAN` on a canvas scale value keeps the current value.
- `Component::$transform`, the Transform of the component's GameObject, as `Behaviour::$transform` already has. Built-in components such as renderers and colliders no longer need `$component->gameObject->transform`.
- `#[FormerlySerializedAs('oldName')]` (also written `#[FormerlySerializedAsAttribute('oldName')]`) keeps the values scenes and prefabs saved for a property after you rename it. Write the property's old name in the attribute, and the value saved under it loads into the renamed property. Repeat the attribute for more than one old name. When a scene holds values under both names, the value under the current name is used. The editor saves the value under the new name the next time it saves the scene or prefab.
- Disabled colours for the content of interactable UI elements: `Button::$disabledTextColor` and `$disabledOutlineColor`, `Toggle::$disabledTextColor` and `$disabledCheckmarkColor`, `Slider::$disabledColor`, `$disabledFillColor` and `$disabledHandleColor`, and `InputField::$disabledTextColor`, `$disabledPlaceholderColor` and `$disabledOutlineColor`. An element that is not interactable draws its text, outline, checkmark, fill and handle in these colours. They default to a mid grey, `Color::fromRGBA(118, 118, 118)`, and a disabled slider's track to `Color::fromRGBA(56, 66, 82, 180)`, so an element that cannot be used looks dimmed with no change to a scene. Scenes saved before these properties existed load with the defaults.
- `Lenga\Engine\UI\Toggle`, a UI element the player switches on and off, with `Canvas::createToggle()` and `Canvas::findToggleByName()`. Its properties cover the label, `$isOn`, `$interactable`, and the box, checkmark and disabled colours, images and sizes.
- `Lenga\Engine\Networking\WebRequest`, which sends an HTTP request to one of the project's web services while the game keeps running. A request names a host from the project's Network settings and a path on it, for example `new WebRequest('leaderboard', '/v1/scores', WebRequestMethod::Post)`; scripts never hold a URL, and the engine refuses hosts the project does not list. Release builds use each host's URL; editor Play and Development builds use its Development URL when it has one. Set `$headers`, `$body` and `$timeout`, or `encodeJsonBody()` for a JSON body, then `send()`. Yield the `WaitForWebRequest` it returns from a coroutine, connect a listener to the `$completed` Signal, or check `$isDone` each frame. `$completed` fires once with the request whenever it ends (success, error, timeout or `cancel()`), at the start of the next frame before Update, in send order. A sent request keeps running until it finishes, times out or is cancelled, even when the script no longer holds it. `$result`, `$responseCode`, `$text`, `$responseHeaders` and `$error` hold the answer; `decodeJsonResponse()` decodes a JSON body and `cancel()` stops a request in progress.
- `WebRequestMethod` (GET, POST, PUT, PATCH, DELETE, HEAD) and `WebRequestResult` (`InProgress`, `Success`, `ConnectionError`, `ProtocolError`, `TimedOut`, `Cancelled`) in `Lenga\Engine\Enumerations`.
- `Lenga\Engine\Core\WaitForWebRequest`, a coroutine wait that ends when a web request finishes.
- `Lenga\Engine\Exceptions\WebRequestRefusedException`, thrown by `WebRequest::send()` with the reason when the engine will not send a request.
- `AudioMixer::setChannelGain()` sets a runtime volume multiplier for a mixer channel and the channels routed through it. Use `0.0` to silence the channel and `1.0` to restore its authored level. The gain carries through preset transitions.
- `SpriteRenderer::$drawMode` (`SpriteDrawMode::Simple` or `SpriteDrawMode::Tiled`) and `SpriteRenderer::$tileSize`. A Tiled sprite repeats its image across its size, one tile every `tileSize` world units.
- `SpriteRenderer::$wrap` chooses what a sprite's image samples past its edges, with the `SpriteWrap` enum in `Lenga\Engine\Enumerations`. `SpriteWrap::ByDrawMode`, the default, clamps a Simple sprite, so its edges no longer blend with the opposite edge under smooth filtering, and repeats a Tiled sprite, so its tiles join. `SpriteWrap::Clamp` and `SpriteWrap::Repeat` choose one for either draw mode.
- `Material::$wrap` chooses what a material's textures sample past their edges, with the `TextureWrap` enum (`Repeat`, `Clamp`, `Mirror`). It defaults to `Repeat`, so tiling, offsets and model UVs outside 0 to 1 repeat the texture.
- `Tween::spriteColorTo()`, which tweens a sprite's colour.
- `CameraRig`, a component that moves the camera on its GameObject. It follows `$target` with per-axis `$dampingTime`, an optional `$deadZone` and `$lookaheadDistance`, keeps a 2D view inside `$boundsMin` and `$boundsMax` when `$boundsEnabled` is set, and eases the camera's Size toward `$targetSize`. `shake()` shakes the view without moving the Transform, and `snapToTarget()` jumps to the followed point. In a 2D scene the rig follows on X and Y and keeps the camera's Z; in a 3D scene it follows on X, Y and Z. The rig runs while the game runs.
- Listed the classes renamed between Lenga lines in `composer.json`, under `extra.lenga.renames`. The editor reads the list when it upgrades a project and rewrites the project's scripts to the new names. A class that moves or changes its name gets an entry under the line that renames it.
- `Material` Surface Options: `surfaceType`, `blendingMode`, `renderFace`, `alphaClipping`, `alphaClipThreshold`, `sortingPriority`, `depthWrite` and `depthTest`, with the enums `MaterialSurfaceType`, `MaterialBlendingMode`, `MaterialRenderFace`, `MaterialDepthWrite` and `MaterialDepthTest`. Names and defaults are the engine's.
- `Material` Emission: `emissionEnabled`, `emissionColor` and `emissionMap`.
- `HdrColor`, a colour with an intensity in exposure stops. `linearValue()` gives the colour decoded to linear times 2^intensity, as the engine computes it.
- `Material::toAssetDocument()` and `Material::fromAssetDocument()`, which write and read a material file's document. They read versions 2 and 3, as the engine writes them. In a version 3 file a texture or shader field holds the asset's ID with its path, so the reference follows the asset when it is renamed or moved; the material shows that path, and keeps the ID when it is written back while the field still names the same asset.
- `Color::toHex()`, `Color::fromHex()` and `Color::tryFromHex()` for `#RRGGBB` and `#RRGGBBAA` strings.
- `Material::toRendererSlot()` and `Material::fromRendererSlot()` (internal), which describe a material to the renderer material bridge.
- `Camera::getMain()`, which returns the camera the engine draws the active scene with: the first enabled camera marked primary on an active GameObject, otherwise the first enabled camera on an active GameObject, or null when no camera qualifies. The engine chooses the camera on every call, through the `camera_get_main` native function.
- `InputField`, a single-line text box in a Canvas, with `Canvas::createInputField()`, `UIElement::createInputField()` and `Canvas::findInputFieldByName()`. Players focus it like a Button; a click, Submit or typing starts editing, Enter submits and Escape cancels. Players can select text with Shift, the pointer, a double click (a word) or Ctrl+A (Cmd+A on macOS), move and delete by word, and copy, cut and paste; Password and Pin fields refuse copy and cut. `$text`, `$placeholder`, `$characterLimit`, `$contentType`, `$maskCharacter`, `$caretPosition`, `$selectionAnchor` and `$restoreOnCancel` set what it holds; `$selectedText`, `$editing`, `$valueChangedThisFrame`, `$submittedThisFrame`, `$cancelledThisFrame` and `$editEndedThisFrame` report what the player did; the `$valueChanged`, `$submitted`, `$cancelled` and `$editEnded` Signals pass the field to their listeners; `beginEditing()`, `endEditing()` and `selectAll()` act on it. Text, placeholder, selection, caret, background and outline have their own colour and size properties.
- `InputFieldContentType` in `Lenga\Engine\Enumerations`: `Standard`, `IntegerNumber`, `DecimalNumber`, `Alphanumeric`, `Name`, `EmailAddress`, `Password` and `Pin`. Each decides which characters a field accepts and which keyboard phones show; Password and Pin show the mask character.
- `UIElement::dispatchNativeEvent()` and `UIElement::releaseNativeElements()` (internal), which the engine calls to deliver UI events to scripts and to let go of destroyed elements.

### Removed

- Removed `Renderer::setColor()`. To assign a plain colour to a renderer, use `$renderer->material = Material::fromColor(Color::fromRGBA(255, 90, 90))`.

## 0.9.1 - 2026-08-07

### Fixed

- Aligned the PHP-side 2D physics compatibility contract with Lenga's positive-Y-down coordinate system and restored the default gravity vector to `(0, 980, 0)`.

## 0.9.0 - 2026-08-06

### Added

- Added `Lenga\Engine\Core\Random`, a gameplay-oriented random helper with an explicit pseudo-random engine and pure-PHP fallback for Web export compatibility.

### Fixed

- Fixed `GameObject::getComponent()` and related component lookup APIs so base component contracts such as `Component`, `ComponentInterface`, `Renderer`, and `RendererInterface` can resolve concrete native renderer wrappers like `TrailRenderer`.
- Fixed `Random`'s pure-PHP generator so Web exports avoid integer overflow warnings when generating seeded gameplay values.

## 0.7.1 - 2026-04-21

### Fixed

- Fixed `Vector4::moveTowards()` so negative `maxDelta` values move away from the target instead of snapping to it.

### Changed

- Added pure-PHP fallbacks for bridge-backed `Vector4` helpers when the native bridge functions are unavailable:
  - `lerp()`
  - `moveTowards()`
  - `clampMagnitude()`
  - `project()`

### Testing

- Added regression coverage for negative-distance `Vector4::moveTowards()` behavior.

## 0.6.0 - 2026-04-19

### Added

- Added first-class 2D effector wrappers for:
  - `PlatformEffector2D`
  - `AreaEffector2D`
  - `PointEffector2D`
  - `SurfaceEffector2D`
  - `BuoyancyEffector2D`
- Expanded `SpriteAnimation` parameter support with:
  - `getInt()`
  - `setInt()`
  - `getFloat()`
  - `setFloat()`
- Extended the PHP bridge/header surface for time scale, gameplay pause control, animator parameter access, and 2D effector bindings.

### Changed

- Improved behaviour and native component reference stability by carrying scene component ids during serialization and reattachment. This makes component resolution more reliable when a game object has multiple native components of the same type.
- Updated `GameObject` component registration so the new native 2D effectors are available through the PHP API.

### Compatibility Notes

- `Transform::translate2D()` now takes a `Vector2` offset instead of separate `dx` and `dy` float arguments.

Old:

```php
$transform->translate2D(10, 0);
```

New:

```php
use Lenga\Engine\Core\Vector2;

$transform->translate2D(new Vector2(10, 0));
```

## 0.5.0 - 2026-04-09

- Added quaternion support and broader 3D math/runtime API coverage.
