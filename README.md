# Lenga PHP Engine

<p align="center">
  <img src="./.github/assets/lenga-mark.svg" width="140" alt="Lenga Engine logo" />
</p>

`lenga/engine` is the PHP gameplay API for [Lenga Engine](https://lengaengine.com).
Use it to write behaviours, handle input, and work with game objects,
physics, UI, and audio. Run and export your games with the native Lenga SDK.

## Get Started

1. Download the [Lenga SDK](https://github.com/lengaengine/php-engine/releases) for Windows x64 or macOS arm64.
2. Create a project in the Lenga Editor. In an existing project, run `composer install` from the directory containing `composer.json` to install its declared dependencies.
3. Add a PHP behaviour to a game object and press **Play**. See the [Lenga guides](https://docs.lengaengine.com/guides) for project setup and scripting.

Composer requires PHP 8.5 with the JSON and mbstring extensions. The API is
published on [Packagist](https://packagist.org/packages/lenga/engine). If you
add it to a project manually, use a constraint compatible with the installed
SDK. For example, for a project targeting Lenga 0.10.3:

```sh
composer require "lenga/engine:~0.10.3"
```

See the [changelog](./CHANGELOG.md) for API changes by release.

## Current API Areas

See [Control a cutscene from PHP](docs/timeline.md) to start, pause, skip or replay a Timeline and handle completion.

The current package includes first-class PHP surfaces for:

- lifecycle-driven behaviours
- scene and object lookup
- transform and vector math
- input and time
- preferences
- prefab instantiation
- 2D rendering and physics
- 3D rendering, physics, collision, and model animation wrappers
- UI canvases, elements, and controls
- runtime event dispatch

## Example: Behaviour Script

```php
<?php

declare(strict_types=1);

namespace Sample\HelloWorld\Scripts;

use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Enumerations\KeyCode;

final class PlayerController extends Behaviour
{
    public function update(): void
    {
        if (Input::getKey(KeyCode::SPACE)) {
            $this->transform->translate(new Vector3(0, -100 * Time::$deltaTime, 0));
        }
    }
}
```

## Example: Runtime Spawning

```php
<?php

declare(strict_types=1);

namespace Sample\HelloWorld\Scripts;

use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Material;
use Lenga\Engine\Core\RectangleRenderer;
use Lenga\Engine\Core\Vector3;

final class RuntimeSpawner extends Behaviour
{
    public function start(): void
    {
        $enemy = $this->gameObject->getScene()?->createGameObject('Enemy')
            ?? GameObject::create('Enemy');

        $enemy->transform->position = new Vector3(320, 180, 0);

        /** @var RectangleRenderer $renderer */
        $renderer = $enemy->addComponent(RectangleRenderer::class);
        $renderer->setSize(48, 48);
        $renderer->material = Material::fromColor(Color::fromRGBA(255, 90, 90));
        $renderer->sortingLayer = 'Foreground';
    }
}
```

To spawn another enemy with the same children and saved script fields,
call `GameObject::instantiate($enemy)`. A script that points to a child
on the enemy will point to the new enemy's child. A link to a separate
object, such as the player, still points to that player.

If a saved field names a component by ID and that ID is missing or
ambiguous, Lenga leaves the link unresolved. Select the intended
component in the Inspector and save the scene. Adding another component
of the same type does not repair the link.

## Example: Position a HUD Marker

Read `Canvas::$visibleRect` to position a marker relative to the game viewport.
The origin is at the top left. Coordinates grow to the right and down.

```php
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\SceneManagement\Scene;

$area = Scene::getActive()?->findCanvas('HUD')?->visibleRect;
if ($area !== null) {
    // Place the point 24 canvas units inside the top-right corner.
    $marker = new Vector2($area->x + $area->width - 24, $area->y + 24);
    $screenPoint = $area->canvasToScreen($marker);
    $canvasPoint = $area->screenToCanvas($screenPoint);
}
```

Read a fresh snapshot after resizing or changing canvas scaling. A missing
viewport returns `null`. Both conversions account for the viewport offset and
scale, leave the input unchanged and preserve points outside the viewport.
Use game screen coordinates directly, without multiplying by display density.
Allow extra margins for device cutouts.

## Example: Local Preferences

```php
<?php

declare(strict_types=1);

namespace Sample\HelloWorld\Scripts;

use Lenga\Engine\Core\Preferences;

Preferences::setFloat('audio.musicVolume', 0.8);
Preferences::save();
```

## Development

Install dev dependencies:

```bash
composer install
```

Run tests:

```bash
composer test
```

## License

The [Composer package metadata](./composer.json) identifies this package as proprietary.
