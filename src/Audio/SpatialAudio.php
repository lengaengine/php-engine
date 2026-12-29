<?php

declare(strict_types=1);

namespace Lenga\Engine\Audio;

use InvalidArgumentException;
use Lenga\Engine\Audio\Enumeration\DistanceRolloff;
use Lenga\Engine\Audio\Enumeration\SpatialMode;

use function is_finite;
use function pack;

/**
 * Placement of an {@see AudioSource} and all its overlapping sounds.
 *
 * Assign a complete setting to {@see AudioSource::$spatial} to change the
 * near and far distances together. The listener follows the primary Game
 * camera until an enabled {@see AudioListener} takes over.
 */
final readonly class SpatialAudio
{
    // The scene schema uses the positive normal range of an IEEE 754 binary32.
    private const float MIN_DISTANCE = 2.0 ** -126;
    private const float MAX_DISTANCE = (2.0 - 2.0 ** -23) * 2.0 ** 127;

    /**
     * @param SpatialMode $mode Choose mixer-only, XY plane or world placement.
     * @param float $nearDistance Radius in world units within which the sound stays at full gain.
     * @param float $farDistance Radius beyond which the placed part is silent.
     * @param DistanceRolloff $rolloff Fade curve between the two radii.
     * @param float $blend Fraction of a 3D sound affected by placement. Leave at 1 for other modes.
     * @param float $doppler Strength of pitch changes due to relative motion, from 0 to 1.
     * @throws InvalidArgumentException If the distances or ratios are out of range,
     *     or if both distances round to the same single-precision value.
     */
    public function __construct(
        public SpatialMode $mode = SpatialMode::NonPositional,
        public float $nearDistance = 1.0,
        public float $farDistance = 100.0,
        public DistanceRolloff $rolloff = DistanceRolloff::Linear,
        public float $blend = 1.0,
        public float $doppler = 0.0,
    ) {
        if (!is_finite($nearDistance) || !is_finite($farDistance)
            || $nearDistance < self::MIN_DISTANCE || $farDistance > self::MAX_DISTANCE
            || $farDistance <= $nearDistance || pack('f', $nearDistance) === pack('f', $farDistance)) {
            throw new InvalidArgumentException(
                'Use positive distances within single-precision range. The far distance must remain greater after rounding.',
            );
        }
        if (!is_finite($blend) || $blend < 0.0 || $blend > 1.0
            || !is_finite($doppler) || $doppler < 0.0 || $doppler > 1.0) {
            throw new InvalidArgumentException('Blend and Doppler must each be between 0 and 1.');
        }
        if ($mode !== SpatialMode::World && $blend !== 1.0) {
            throw new InvalidArgumentException('Only 3D sounds support a blend.');
        }
    }

    /**
     * @internal Reads the current settings returned by the runtime.
     * @param array<string, mixed> $state
     */
    public static function fromNative(array $state): self
    {
        return new self(
            mode: SpatialMode::from($state['mode']),
            nearDistance: $state['nearDistance'],
            farDistance: $state['farDistance'],
            rolloff: DistanceRolloff::from($state['rolloff']),
            blend: $state['blend'] ?? 1.0,
            doppler: $state['doppler'],
        );
    }
}
