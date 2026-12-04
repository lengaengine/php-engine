<?php

declare(strict_types=1);

namespace Lenga\Engine\Attributes;

/**
 * Another name for the {@see FormerlySerializedAs} attribute. Use {@see FormerlySerializedAs} in your scripts.
 *
 * The engine and the editor read `#[FormerlySerializedAsAttribute('areaWidth')]` the same way as
 * `#[FormerlySerializedAs('areaWidth')]`. PHP itself does not treat
 * `FormerlySerializedAsAttribute` as an attribute class, so code that reads
 * attributes through reflection and calls `newInstance()` on it gets an
 * Error. Writing `#[FormerlySerializedAs('areaWidth')]` works in both places.
 */
final class FormerlySerializedAsAttribute extends FormerlySerializedAs
{
}
