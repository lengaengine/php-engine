<?php

declare(strict_types=1);

namespace Lenga\Engine\Attributes;

use Attribute;

/**
 * Keeps a property out of saved scene data.
 *
 * Public properties of a Behaviour are saved with the scene. Add
 * `#[NonSerialized]` to one whose value your code works out while the game
 * runs, so a scene never stores it:
 *
 * ```php
 * use Lenga\Engine\Attributes\NonSerialized;
 * use Lenga\Engine\Core\Behaviour;
 *
 * final class Enemy extends Behaviour
 * {
 *     public int $maxHealth = 100;
 *
 *     #[NonSerialized]
 *     public int $currentHealth = 0;
 *
 *     public function start(): void
 *     {
 *         $this->currentHealth = $this->maxHealth;
 *     }
 * }
 * ```
 *
 * A property that isn't saved isn't shown in the Inspector either. To show a
 * value without saving it, give it a `get` hook instead of storing it.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class NonSerialized
{
}
