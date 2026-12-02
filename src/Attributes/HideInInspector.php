<?php

declare(strict_types=1);

namespace Lenga\Engine\Attributes;

use Attribute;

/**
 * Keeps a property out of the Inspector. Its value is still saved with the
 * scene.
 *
 * Public properties of a Behaviour are shown in the Inspector and saved with
 * the scene. Add `#[HideInInspector]` to a property that should keep its
 * saved value but not be edited in the Inspector:
 *
 * ```php
 * use Lenga\Engine\Attributes\HideInInspector;
 * use Lenga\Engine\Core\Behaviour;
 *
 * final class Door extends Behaviour
 * {
 *     public float $openSpeed = 2.0;
 *
 *     #[HideInInspector]
 *     public string $lockId = 'gate-a';
 * }
 * ```
 *
 * To keep a value out of the saved scene as well, use `#[NonSerialized]`.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class HideInInspector
{
}
