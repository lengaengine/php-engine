<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use function array_key_exists;
use function explode;
use function is_array;
use function is_int;
use function is_string;
use function str_contains;
use function str_ends_with;
use function strpbrk;
use function trim;

/**
 * A reference to a project asset as the engine stores it in an asset file:
 * a record of the asset's ID, its project path and its kind, written in a
 * field in place of a plain path once the asset has an ID, so the reference
 * follows the asset when it is renamed or moved.
 *
 * Scripts see the record's path. A document read and written back keeps the
 * record while that path is unchanged, as the engine's own files do.
 *
 * @internal
 */
final readonly class ProjectAssetReference
{
    /**
     * The key whose presence marks a record, and the record format it holds.
     * These match the engine's project-asset-reference contract.
     */
    public const string MARKER = '__lengaAssetReference';
    public const int VERSION = 1;
    public const string ID = 'assetId';
    public const string PATH = 'assetPath';
    public const string KIND = 'assetKind';

    /**
     * @param array<string, mixed> $record The record as the document holds it.
     */
    private function __construct(
        public array $record,
        public string $path,
    ) {
    }

    /**
     * Whether a document value is a stored record, valid or not, rather than
     * a path.
     */
    public static function isRecord(mixed $value): bool
    {
        return is_array($value) && array_key_exists(self::MARKER, $value);
    }

    /**
     * The reference a document value holds, when it is a record of this
     * format for an asset of `$kind` with an ID and a normalized project
     * path. Anything else is null; the engine reads such a record as no
     * asset.
     */
    public static function tryFrom(mixed $value, string $kind): ?self
    {
        if (!self::isRecord($value)) {
            return null;
        }

        $id = $value[self::ID] ?? null;
        $path = $value[self::PATH] ?? null;
        if (
            !is_int($value[self::MARKER]) || $value[self::MARKER] !== self::VERSION
            || !is_string($id) || $id === '' || trim($id) !== $id || str_contains($id, "\0")
            || !is_string($path) || !self::isNormalizedPath($path)
            || ($value[self::KIND] ?? null) !== $kind
        ) {
            return null;
        }

        return new self($value, $path);
    }

    private static function isNormalizedPath(string $path): bool
    {
        if ($path === '' || str_ends_with($path, '/') || strpbrk($path, "\\:\0") !== false) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }
}
