<?php

declare(strict_types=1);

namespace Lenga\Engine\Internal;

use Lenga\Engine\Audio\AudioClip;
use Lenga\Engine\Audio\AudioMixer;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\Component;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Signal;
use Lenga\Engine\Core\SignalSubscription;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\Vector4;
use Lenga\Engine\UI\Canvas;
use Lenga\Engine\UI\UIElement;
use LogicException;
use ReflectionClass;
use ReflectionProperty;
use ReflectionReference;
use stdClass;
use UnitEnum;
use WeakMap;

/** @internal Transfers the saved fields of one live hierarchy before any copy wakes up. */
final class InstanceProperties
{
    /** @var array<class-string, list<ReflectionProperty>> */
    private static array $fields = [];

    /** @var WeakMap<object, object> Shared managed references belong to this copy only. */
    private WeakMap $values;

    private readonly object $skip;

    /** @var array<string, true> References on the current array path. */
    private array $visiting = [];

    /**
     * The native maps are keyed by source instance ID. Create PHP wrappers only
     * for targets reached through a saved field.
     *
     * @param array<int, array|GameObject> $objects
     * @param array<int, array|Component|Behaviour> $components
     */
    private function __construct(private array $objects, private array $components)
    {
        $this->values = new WeakMap();
        $this->skip = new stdClass();
    }

    /**
     * Copy all scripts in one pass, including links to scripts later in the hierarchy.
     *
     * @param list<array{Behaviour, Behaviour}> $pairs
     * @param array<int, array> $objects Target GameObject lookup data.
     * @param array<int, array|Behaviour> $components Target native lookup data or attached scripts.
     */
    public static function copy(array $pairs, array $objects, array $components): void
    {
        $copy = new self($objects, $components);
        foreach ($pairs as [$source, $target]) {
            $copy->copyFields($source, $target);
        }
    }

    private function copyFields(object $source, object $target): void
    {
        $fields = self::$fields[$source::class] ??= array_values(array_filter(
            (new ReflectionClass($source))->getProperties(),
            SerializedProperties::isSaved(...),
        ));
        foreach ($fields as $field) {
            if (!$field->isInitialized($source)) {
                continue;
            }

            // Reading or assigning through a hook could run gameplay during construction.
            $value = $this->copyValue($field->getRawValue($source));
            if ($value !== $this->skip) {
                $field->setRawValue($target, $value);
            }
        }
    }

    /** Runtime-only values inside mixed fields and lists have no saved representation. */
    private function copyValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $items = [];
            foreach ($value as $key => $item) {
                $ref = is_array($item) ? ReflectionReference::fromArrayElement($value, $key)?->getId() : null;
                if ($ref !== null) {
                    if (isset($this->visiting[$ref])) {
                        throw new LogicException('Cannot copy a recursive list in a saved field.');
                    }
                    $this->visiting[$ref] = true;
                }
                $copy = $this->copyValue($item);
                if ($ref !== null) {
                    unset($this->visiting[$ref]);
                }
                if ($copy !== $this->skip) {
                    $items[$key] = $copy;
                }
            }
            return $items;
        }
        if (!is_object($value)) {
            return is_scalar($value) || $value === null ? $value : $this->skip;
        }
        if ($value instanceof GameObject) {
            $id = $value->getInstanceId();
            if ($id === null || !array_key_exists($id, $this->objects)) {
                return $value;
            }
            $target = $this->objects[$id];
            if ($target instanceof GameObject) {
                return $target;
            }
            $copyId = $target['id'] ?? null;
            if (!is_int($copyId) || $copyId <= 0 || array_key_exists($copyId, $this->objects)) {
                throw new LogicException("Invalid copy of GameObject $id.");
            }
            return $this->objects[$id] = GameObject::fromNativeLookupData($target);
        }
        if ($value instanceof Transform) {
            $owner = $value->gameObject;
            $target = $this->copyValue($owner);
            return $owner === $target ? $value : $target->transform;
        }
        if ($value instanceof Component || $value instanceof Behaviour) {
            $id = $value->getInstanceId();
            if ($id === null) {
                return $value;
            }
            $target = $this->components[$id] ?? null;

            // An external link stays on its owner. An incomplete internal pair
            // must fail before the new script can act on the original object.
            $owner = $value->gameObject;
            $ownerId = $owner->getInstanceId();
            $copiedOwner = $ownerId !== null && isset($this->objects[$ownerId]);
            if ($target === null && !$copiedOwner) {
                return $value;
            }
            if ($target === null || !$copiedOwner) {
                throw new LogicException("Incomplete copy of component $id on GameObject $ownerId.");
            }
            // Native lookups, attached scripts and cached wrappers must agree on the owner.
            $copy = $this->copyValue($owner);
            $copyId = $copy->getInstanceId();
            $wrongOwner = is_array($target)
                ? isset($target['gameObjectId']) && $target['gameObjectId'] !== $copyId
                : $target->gameObject->getInstanceId() !== $copyId;
            if ($wrongOwner) {
                throw new LogicException("Copied component $id belongs to a different GameObject.");
            }
            // Native calls address the component directly. A new owner cannot
            // make an ID from the source hierarchy safe to reuse.
            $componentId = is_array($target) ? ($target['id'] ?? null) : $target->getInstanceId();
            if (!is_int($componentId) || $componentId <= 0 || array_key_exists($componentId, $this->components)) {
                throw new LogicException("Invalid copy of component $id.");
            }
            if (!is_array($target)) {
                return $target;
            }
            $target['gameObject'] = $copy;
            return $this->components[$id] = GameObject::wrapNativeComponentLookupData($target)
                ?? throw new LogicException("Unable to wrap copied component $id.");
        }
        if ($value instanceof UnitEnum || $value instanceof AudioClip || $value instanceof AudioMixer
            || $value instanceof UIElement || $value instanceof Canvas) {
            return $value;
        }
        if ($value instanceof Signal || $value instanceof SignalSubscription) {
            return $this->skip;
        }
        if (isset($this->values[$value])) {
            return $this->values[$value];
        }
        if ($value instanceof Vector2 || $value instanceof Vector3 || $value instanceof Vector4 || $value instanceof Color) {
            return $this->values[$value] = clone $value;
        }

        $class = new ReflectionClass($value);
        if ($class->isInternal()) {
            return $this->skip;
        }
        $target = $this->values[$value] = $class->newInstanceWithoutConstructor();
        $this->copyFields($value, $target);
        return $target;
    }
}
