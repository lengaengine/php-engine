<?php

declare(strict_types=1);

namespace Lenga\Engine\Internal;

use Throwable;

use function class_exists;
use function json_encode;
use function ltrim;

use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_PRESERVE_ZERO_FRACTION;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * Internal entry point the game player's `--describe-scripts` mode calls: the
 * description of each named class, as the editor and `lenga validate` read
 * it. Classes load through the autoloaders the project's bootstrap.php
 * registered, as they do when a scene loads.
 */
final class ScriptDescriptions
{
    private function __construct()
    {
    }

    /**
     * A JSON object with one entry per class name: the class's description
     * ({@see SerializedProperties::describe()}), or `{"error": "..."}` when
     * the class can't be loaded. A leading backslash in a name is ignored;
     * the entry keeps the name as given.
     *
     * @param list<string> $classNames
     */
    public static function describeJson(array $classNames): string
    {
        $descriptions = [];
        foreach ($classNames as $className) {
            $descriptions[$className] = self::describeClass(ltrim($className, '\\'));
        }

        return json_encode(
            (object) $descriptions,
            JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES
                | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function describeClass(string $className): array
    {
        try {
            if ($className === '' || !class_exists($className)) {
                return ['error' => "No class {$className} is declared, or the project's autoloader can't find it."];
            }

            return [
                ...SerializedProperties::describe($className),
                'uiEventMethods' => UiEventMethods::describe($className),
            ];
        } catch (Throwable $exception) {
            return ['error' => "{$className} can't be loaded: {$exception->getMessage()}"];
        }
    }
}
