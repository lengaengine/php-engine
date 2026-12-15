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
