<?php

declare(strict_types=1);

namespace Lenga\Engine\Internal;

use Lenga\Engine\Attributes\NonSerialized;
use Lenga\Engine\Attributes\SerializeField;
use Lenga\Engine\Attributes\SerializeReference;
use Lenga\Engine\Core\Signal;
use Lenga\Engine\Core\SignalSubscription;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Throwable;

use function array_filter;
use function array_map;
use function array_values;
use function usort;
use function in_array;
use function is_array;
use function is_scalar;
use function json_encode;

/**
 * The one rule for which script properties a scene saves, and the
 * description of a script's saved properties the editor and `lenga validate`
 * read. The game player applies saved values by the same rule.
 *
 * A property is saved when it:
 * - belongs to an instance, not the class (not static);
 * - is public, or has #[SerializeField] or #[SerializeReference];
 * - stores a value: a property with only hooks stores nothing;
 * - is not readonly;
 * - has no #[NonSerialized];
 * - isn't a Signal or SignalSubscription, which connect code, not data.
 *
 * #[HideInInspector] hides a saved property from the Inspector and keeps it
 * saved.
 */
final class SerializedProperties
{
    private const array UNSAVED_TYPES = [Signal::class, SignalSubscription::class];

    private function __construct()
    {
    }

    public static function isSaved(ReflectionProperty $property): bool
    {
        return self::whyNotSaved($property) === null;
    }

    /**
     * Why a property isn't saved, in a few words for a message; null when it
     * is.
     */
    public static function whyNotSaved(ReflectionProperty $property): ?string
    {
        if ($property->isStatic()) {
            return 'it is static';
        }
        if ($property->isVirtual()) {
            return 'it is worked out by its hooks and stores nothing';
        }
        if ($property->isReadOnly()) {
            return 'it is readonly';
        }
        if ($property->getAttributes(NonSerialized::class) !== []) {
            return 'it has #[NonSerialized]';
        }
        if (!$property->isPublic()
            && $property->getAttributes(SerializeField::class) === []
            && $property->getAttributes(SerializeReference::class) === []
        ) {
            return 'it is not public and has no #[SerializeField]';
        }
        $type = $property->getType();
        if ($type instanceof ReflectionNamedType && in_array($type->getName(), self::UNSAVED_TYPES, true)) {
            return 'a ' . $type->getName() . ' connects code and holds no data';
        }

        return null;
    }

    /**
     * The saved properties of a class, base class first, each as the editor
     * reads it: name, declaring class, visibility, type, whether it takes
     * null, its default when it has one a scene file can hold, and its
     * attributes with their arguments.
     *
     * @param class-string $className
     * @return list<array<string, mixed>>
     */
    public static function describe(string $className): array
    {
        // The properties the class has: a base class's private property
        // isn't one, as PHP doesn't give it to the subclass.
        $class = new ReflectionClass($className);
        $depth = [];
        for ($level = $class, $index = 0; $level !== false; $level = $level->getParentClass(), ++$index) {
            $depth[$level->getName()] = $index;
        }

        $properties = array_values(array_filter(
            $class->getProperties(),
            static fn (ReflectionProperty $property): bool => self::isSaved($property),
        ));
        // Base class first; within a class, in declaration order.
        usort($properties, static fn (ReflectionProperty $a, ReflectionProperty $b): int =>
            $depth[$b->getDeclaringClass()->getName()] <=> $depth[$a->getDeclaringClass()->getName()]);

        return array_map(self::describeProperty(...), $properties);
    }

    /**
     * @return array<string, mixed>
     */
    private static function describeProperty(ReflectionProperty $property): array
    {
        $type = $property->getType();
        $entry = [
            'name' => $property->getName(),
            'declaringClass' => $property->getDeclaringClass()->getName(),
            'visibility' => $property->isPublic() ? 'public' : ($property->isProtected() ? 'protected' : 'private'),
            'type' => $type instanceof ReflectionType ? (string) $type : '',
            'typeNames' => self::typeNames($type),
            'nullable' => $type === null || $type->allowsNull(),
            'attributes' => [],
        ];

        if ($property->hasDefaultValue()) {
            $default = $property->getDefaultValue();
            if (self::isFileValue($default)) {
                $entry['default'] = $default;
            }
        }

        foreach ($property->getAttributes() as $attribute) {
            $arguments = [];
            try {
                foreach ($attribute->getArguments() as $key => $argument) {
                    if (self::isFileValue($argument)) {
                        $arguments[$key] = $argument;
                    }
                }
            } catch (Throwable) {
                // An argument that can't be evaluated (an unknown constant)
                // is left out; the attribute's name still describes it.
            }
            $entry['attributes'][] = ['name' => $attribute->getName(), 'arguments' => $arguments];
        }

        return $entry;
    }

    /**
     * @return list<string>
     */
    private static function typeNames(?ReflectionType $type): array
    {
        if ($type instanceof ReflectionNamedType) {
            return [$type->getName()];
        }
        if ($type instanceof ReflectionUnionType) {
            $names = [];
            foreach ($type->getTypes() as $part) {
                if ($part instanceof ReflectionNamedType) {
                    $names[] = $part->getName();
                }
            }
            return $names;
        }
        return [];
    }

    private static function isFileValue(mixed $value): bool
    {
        return $value === null || is_scalar($value) || (is_array($value) && json_encode($value) !== false);
    }
}
