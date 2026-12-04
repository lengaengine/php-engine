<?php

declare(strict_types=1);

namespace Lenga\Engine\Internal;

use Lenga\Engine\Core\Behaviour;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

/** Supplies the Inspector with the compatible signatures of UI event methods. */
final class UiEventMethods
{
    /**
     * @param class-string $className
     * @return list<array{name: string, accepts: list<string>}>
     */
    public static function describe(string $className): array
    {
        $class = new ReflectionClass($className);
        if (!$class->isSubclassOf(Behaviour::class)) {
            return [];
        }

        $base = new ReflectionClass(Behaviour::class);
        $description = [];
        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();
            if ($method->isStatic() || $method->isAbstract() || str_starts_with($name, '__')
                || $base->hasMethod($name) || self::isEngineCallback($name)) {
                continue;
            }

            $accepts = [];
            $required = $method->getNumberOfRequiredParameters();
            if ($required === 0) {
                $accepts[] = UiEventArgument::None->value;
            }
            $parameter = $method->getParameters()[0] ?? null;
            if ($required <= 1 && $parameter !== null && !$parameter->isPassedByReference()) {
                foreach ([UiEventArgument::Text, UiEventArgument::Number, UiEventArgument::Flag] as $argument) {
                    if (self::accepts($parameter->getType(), $argument)) {
                        $accepts[] = $argument->value;
                    }
                }
            }
            if ($accepts !== []) {
                $description[] = ['name' => $name, 'accepts' => $accepts];
            }
        }

        usort($description, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
        return $description;
    }

    private static function isEngineCallback(string $name): bool
    {
        // Optional engine hooks are reserved even when the Behaviour base
        // class does not declare them and a script omits their type hints.
        return strcasecmp($name, 'onAnimationEvent') === 0
            || preg_match('/\Aon(?:Collision|Trigger)(?:Enter|Stay|Exit)(?:2D|3D)?\z/i', $name) === 1;
    }

    private static function accepts(?ReflectionType $type, UiEventArgument $argument): bool
    {
        if ($type === null) {
            return true;
        }
        if ($type instanceof ReflectionNamedType) {
            return $type->isBuiltin() && ($type->getName() === $argument->value || $type->getName() === 'mixed');
        }
        if ($type instanceof ReflectionUnionType) {
            return array_any($type->getTypes(), static fn(ReflectionType $member): bool => self::accepts($member, $argument));
        }
        return false;
    }
}
