<?php

declare(strict_types=1);

namespace Lenga\Engine\Attributes;

use Attribute;

/**
 * Keeps the values scenes and prefabs saved for a property after you rename it.
 *
 * A scene saves each field's value under the property's name. When you rename
 * the property, write its old name in this attribute, and the value saved
 * under the old name is loaded into the renamed property:
 *
 * ```php
 * use Lenga\Engine\Attributes\FormerlySerializedAs;
 * use Lenga\Engine\Core\Behaviour;
 *
 * final class Spawner extends Behaviour
 * {
 *     #[FormerlySerializedAs('areaWidth')]
 *     public float $spawnWidth = 10.0;
 * }
 * ```
 *
 * Use it each time you rename a saved property that scenes or prefabs already
 * hold values for. Repeat the attribute to keep values from more than one old
 * name. When a scene holds values under both names, the value under the
 * current name is used.
 *
 * The editor saves the value under the new name the next time it saves the
 * scene or prefab. Keep the attribute until every scene and prefab that held
 * the old name has been saved again, or as long as a build may load one that
 * hasn't.
 *
 * Without the attribute, a renamed property starts at its default value, and
 * the value under the old name is dropped when the editor next saves the
 * scene. `FormerlySerializedAsAttribute` is another name for this attribute.
 * Write `FormerlySerializedAs`.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
class FormerlySerializedAs
{
    /**
     * Creates the attribute with the property's old name.
     *
     * @param string $oldName The name the property had when scenes saved its value, without the `$`.
     */
    public function __construct(
        public readonly string $oldName,
    )
    {
    }
}
