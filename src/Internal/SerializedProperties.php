<?php

declare(strict_types=1);

namespace Lenga\Engine\Internal;

use BackedEnum;
use Lenga\Engine\Attributes\FormerlySerializedAs;
use Lenga\Engine\Attributes\NonSerialized;
use Lenga\Engine\Attributes\SerializeField;
use Lenga\Engine\Attributes\SerializeReference;
use Lenga\Engine\Audio\AudioClip;
use Lenga\Engine\Audio\AudioMixer;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Signal;
use Lenga\Engine\Core\SignalSubscription;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\Vector4;
use Lenga\Engine\Interfaces\ComponentInterface;
use Lenga\Engine\UI\Canvas;
use Lenga\Engine\UI\UIElement;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Throwable;
use UnitEnum;

use function array_map;
use function class_exists;
use function enum_exists;
use function in_array;
use function interface_exists;
use function is_a;
use function is_subclass_of;
use function usort;
use function is_array;
use function is_scalar;
use function is_string;
use function json_encode;
use function str_starts_with;

/**
 * The one rule for which script properties a scene saves, and the
 * description of a script's saved properties the editor and `lenga validate`
 * read. The game player applies saved values by the same rule.
 *
 * A property is saved when it:
 * - has a name that does not start with the underscore reserved for scene data;
 * - belongs to an instance, not the class (not static);
 * - is public, or has #[SerializeField] or #[SerializeReference];
 * - stores a value: a property with only hooks stores nothing;
 * - is not readonly;
 * - has no #[NonSerialized];
 * - isn't a Signal or SignalSubscription, which connect code, not data;
 * - has a type a scene can hold ({@see whyTypeNotHeld()}).
 *
 * #[HideInInspector] hides a saved property from the Inspector and keeps it
 * saved. #[FormerlySerializedAs] gives a saved property the value a scene
 * saved under an old name ({@see propertyForFormerName()}).
 */
final class SerializedProperties
{
    private const array UNSAVED_TYPES = [Signal::class, SignalSubscription::class];

    /** The built-in types a value in a scene file can be. */
    private const array HELD_BUILTIN_TYPES = ['int', 'float', 'bool', 'string', 'array', 'iterable', 'mixed', 'null', 'false', 'true'];

    /**
     * The engine's classes a scene holds: values saved field by field, and
     * assets and scene objects saved as references.
     */
    private const array HELD_ENGINE_CLASSES = [
        Vector2::class,
        Vector3::class,
        Vector4::class,
        Color::class,
        AudioClip::class,
        AudioMixer::class,
        GameObject::class,
        Transform::class,
        Canvas::class,
    ];

    private function __construct()
    {
    }

    public static function isSaved(ReflectionProperty $property): bool
    {
        return self::whyNotSaved($property) === null;
    }

    /** Whether a key is reserved for scene metadata rather than script state. */
    public static function isReservedName(string $name): bool
    {
        return str_starts_with($name, '_');
    }

    /**
     * Why a property isn't saved, in a few words for a message; null when it
     * is.
     */
    public static function whyNotSaved(ReflectionProperty $property): ?string
    {
        if (self::isReservedName($property->getName())) {
            return 'its name starts with an underscore reserved for scene data';
        }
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

        return self::whyTypeNotHeld($property);
    }

    /**
     * The saved property that takes a value a scene saved under a name the
     * class doesn't save: the first saved property, in the order describe()
     * lists them, whose #[FormerlySerializedAs] names it. Null
     * when the class saves a property with that name, or no saved property
     * names it.
     *
     * @param ReflectionClass<object> $class
     */
    public static function propertyForFormerName(ReflectionClass $class, string $name): ?ReflectionProperty
    {
        if ($name === '' || self::isReservedName($name)
            || ($class->hasProperty($name) && self::isSaved($class->getProperty($name)))
        ) {
            return null;
        }

        foreach (self::orderedProperties($class) as $property) {
            if (in_array($name, self::formerNames($property), true) && self::isSaved($property)) {
                return $property;
            }
        }

        return null;
    }

    /**
     * The old names a property's #[FormerlySerializedAs] attributes give, in
     * the order they are written.
     *
     * @return list<string>
     */
    public static function formerNames(ReflectionProperty $property): array
    {
        $names = [];
        $attributes = $property->getAttributes(FormerlySerializedAs::class, ReflectionAttribute::IS_INSTANCEOF);
        foreach ($attributes as $attribute) {
            // The arguments, not newInstance(): PHP doesn't instantiate the
            // FormerlySerializedAsAttribute spelling.
            $arguments = $attribute->getArguments();
            $oldName = $arguments['oldName'] ?? $arguments[0] ?? null;
            if (is_string($oldName) && $oldName !== '') {
                $names[] = $oldName;
            }
        }

        return $names;
    }

    /**
     * Why a scene can't hold a value of a property's type, in a few words
     * for a message; null when it can. A scene holds a value of:
     * - no declared type, or a built-in type a file value can be: int,
     *   float, bool, string, array, iterable, mixed, null, false, true;
     * - an enum, saved as its case;
     * - Vector2, Vector3, Vector4 or Color, saved field by field;
     * - an AudioClip or AudioMixer asset, saved as a reference to it;
     * - a GameObject, Transform, Canvas, UI element, or a component or
     *   behaviour (any class or interface that is a ComponentInterface),
     *   saved as a reference to it in the scene;
     * - any class or interface, when the property has #[SerializeReference]:
     *   the object is saved with its class and fields.
     * A union is held when every type in it is. Any other object type (an
     * interface or class without #[SerializeReference], `object`, an
     * intersection) is set by code, not by a scene.
     */
    public static function whyTypeNotHeld(ReflectionProperty $property): ?string
    {
        $type = $property->getType();
        if ($type === null) {
            return null;
        }

        $serializeReference = $property->getAttributes(SerializeReference::class) !== [];
        $parts = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        $held = true;
        foreach ($parts as $part) {
            // An intersection, alone or in a union, is no type a saved value
            // is restored as.
            if (!$part instanceof ReflectionNamedType
                || !self::isHeldNamedType($part, $property, $serializeReference)
            ) {
                $held = false;
                break;
            }
        }
        if ($held) {
            return null;
        }

        return "its type, {$type}, is not one a scene can hold (an object it saves needs #[SerializeReference])";
    }

    /**
     * A class's properties as a scene sees them, base class first and in
     * declaration order within a class:
     * - `properties`: the saved properties, each as the editor reads it:
     *   name, declaring class, visibility, type, whether it takes null, its
     *   default when it has one a scene file can hold, its attributes with
     *   their arguments, and for an enum its cases as a scene saves them;
     * - `unsaved`: every other property, with the reason it isn't saved
     *   ({@see whyNotSaved()}), so a saved value for it can be told apart
     *   from one for a property the class doesn't declare.
     *
     * @param class-string $className
     * @return array{properties: list<array<string, mixed>>, unsaved: list<array{name: string, reason: string}>}
     */
    public static function describe(string $className): array
    {
        $saved = [];
        $unsaved = [];
        foreach (self::orderedProperties(new ReflectionClass($className)) as $property) {
            $reason = self::whyNotSaved($property);
            if ($reason === null) {
                $saved[] = self::describeProperty($property);
            } else {
                $unsaved[] = ['name' => $property->getName(), 'reason' => $reason];
            }
        }

        return ['properties' => $saved, 'unsaved' => $unsaved];
    }

    /**
     * The properties the class has, base class first and in declaration
     * order within a class: the order describe() lists them in. A base
     * class's private property isn't one, as PHP doesn't give it to the
     * subclass.
     *
     * @param ReflectionClass<object> $class
     * @return list<ReflectionProperty>
     */
    private static function orderedProperties(ReflectionClass $class): array
    {
        $depth = [];
        for ($level = $class, $index = 0; $level !== false; $level = $level->getParentClass(), ++$index) {
            $depth[$level->getName()] = $index;
        }

        $properties = $class->getProperties();
        usort($properties, static fn (ReflectionProperty $a, ReflectionProperty $b): int =>
            $depth[$b->getDeclaringClass()->getName()] <=> $depth[$a->getDeclaringClass()->getName()]);

        return $properties;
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
            try {
                $default = self::fileValue($property->getDefaultValue());
                if (self::isFileValue($default)) {
                    $entry['default'] = $default;
                }
            } catch (Throwable) {
                // A default that can't be evaluated (an unknown constant)
                // is left out, as for an attribute argument.
            }
        }

        foreach (self::namedTypes($type) as $part) {
            $typeName = $part->getName();
            if (!$part->isBuiltin() && !in_array($typeName, ['self', 'static', 'parent'], true)
                && enum_exists($typeName)
            ) {
                $entry['enum'] = self::describeEnum($typeName);
                break;
            }
        }

        foreach ($property->getAttributes() as $attribute) {
            $arguments = [];
            try {
                foreach ($attribute->getArguments() as $key => $argument) {
                    $argument = self::fileValue($argument);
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
        return array_map(static fn (ReflectionNamedType $part): string => $part->getName(), self::namedTypes($type));
    }

    /**
     * The named types of a property's type: the type itself, or each named
     * member of a union. An intersection has none a scene value can be.
     *
     * @return list<ReflectionNamedType>
     */
    private static function namedTypes(?ReflectionType $type): array
    {
        if ($type instanceof ReflectionNamedType) {
            return [$type];
        }
        if ($type instanceof ReflectionUnionType) {
            $parts = [];
            foreach ($type->getTypes() as $part) {
                if ($part instanceof ReflectionNamedType) {
                    $parts[] = $part;
                }
            }
            return $parts;
        }
        return [];
    }

    private static function isHeldNamedType(
        ReflectionNamedType $type,
        ReflectionProperty $property,
        bool $serializeReference,
    ): bool {
        $typeName = $type->getName();
        if ($type->isBuiltin()) {
            return in_array($typeName, self::HELD_BUILTIN_TYPES, true);
        }
        if (in_array($typeName, ['self', 'static', 'parent'], true)) {
            $class = $property->getDeclaringClass();
            $resolved = $typeName === 'parent' ? $class->getParentClass() : $class;
            if ($resolved === false) {
                return false;
            }
            $typeName = $resolved->getName();
        }
        if (!class_exists($typeName) && !interface_exists($typeName) && !enum_exists($typeName)) {
            return false;
        }

        return enum_exists($typeName)
            || in_array($typeName, self::HELD_ENGINE_CLASSES, true)
            || is_a($typeName, ComponentInterface::class, true)
            || is_a($typeName, UIElement::class, true)
            || $serializeReference;
    }

    /**
     * An enum's JSON-representable cases: a backed case by its value, any
     * other case by its name.
     *
     * @param class-string<UnitEnum> $enumName
     * @return array{backed: bool, cases: list<array{name: string, value: int|string}>}
     */
    private static function describeEnum(string $enumName): array
    {
        $cases = [];
        foreach ($enumName::cases() as $case) {
            $value = self::fileValue($case);
            if (self::isFileValue($value)) {
                $cases[] = ['name' => $case->name, 'value' => $value];
            }
        }

        return ['backed' => is_subclass_of($enumName, BackedEnum::class), 'cases' => $cases];
    }

    /**
     * A value as a scene file holds it: an enum case as its saved form, any
     * other value as it is.
     */
    private static function fileValue(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }
        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        return $value;
    }

    private static function isFileValue(mixed $value): bool
    {
        return $value === null || ((is_scalar($value) || is_array($value)) && json_encode($value) !== false);
    }
}
