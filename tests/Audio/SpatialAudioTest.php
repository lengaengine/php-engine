<?php

declare(strict_types=1);

namespace {
    function lenga_internal_audio_source_set_spatial(
        int $componentId,
        string $mode,
        string $rolloff,
        float $nearDistance,
        float $farDistance,
        float $blend,
        float $doppler,
    ): bool {
        if ($componentId === 0) {
            return false;
        }

        $settings = compact('mode', 'rolloff', 'nearDistance', 'farDistance', 'doppler');
        if ($mode === 'World') {
            $settings['blend'] = $blend;
        }
        $GLOBALS['lenga_spatial_settings'][$componentId] = $settings;
        return true;
    }

    /** @return array<string, mixed>|false */
    function lenga_internal_audio_source_get_spatial(int $componentId): array|false
    {
        return $GLOBALS['lenga_spatial_settings'][$componentId] ?? false;
    }

    function lenga_internal_audio_listener_get_volume(?int $componentId): float|false
    {
        return $componentId === 0 ? false : ($GLOBALS['lenga_listener_volume'][$componentId ?? 'session'] ?? 1.0);
    }

    function lenga_internal_audio_listener_set_volume(?int $componentId, float $volume): bool
    {
        if ($componentId === 0) {
            return false;
        }
        $GLOBALS['lenga_listener_volume'][$componentId ?? 'session'] = $volume;
        return true;
    }
}

namespace Lenga\Engine\Tests\Audio {
    use InvalidArgumentException;
    use Lenga\Engine\Audio\AudioListener;
    use Lenga\Engine\Audio\AudioSource;
    use Lenga\Engine\Audio\Enumeration\DistanceRolloff;
    use Lenga\Engine\Audio\Enumeration\SpatialMode;
    use Lenga\Engine\Audio\SpatialAudio;
    use Lenga\Engine\Core\GameObject;
    use PHPUnit\Framework\Attributes\DataProvider;
    use PHPUnit\Framework\TestCase;
    use RuntimeException;

    final class SpatialAudioTest extends TestCase
    {
        protected function tearDown(): void
        {
            unset($GLOBALS['lenga_spatial_settings'], $GLOBALS['lenga_listener_volume']);
        }

        public function testTwoSourcesOnOneObjectKeepTheirOwnSettings(): void
        {
            $owner = new GameObject('Aircraft');
            $first = new AudioSource($owner, 10);
            $second = new AudioSource($owner, 11);
            $world = new SpatialAudio(SpatialMode::World, 2, 300, DistanceRolloff::Inverse, .6, .3);
            $plane = new SpatialAudio(SpatialMode::Planar, 1, 90);
            $first->spatial = $world;
            $second->spatial = $plane;
            self::assertEquals($world, $first->spatial);
            self::assertEquals($plane, $second->spatial);
            self::assertSame('World', $GLOBALS['lenga_spatial_settings'][10]['mode']);
            self::assertArrayNotHasKey('blend', $GLOBALS['lenga_spatial_settings'][11]);
            $first->spatial = new SpatialAudio();
            self::assertSame(SpatialMode::NonPositional, $first->spatial->mode);
            self::assertSame(1.0, $first->spatial->blend);
            self::assertArrayNotHasKey('blend', $GLOBALS['lenga_spatial_settings'][10]);
            self::assertEquals($plane, $second->spatial);
        }

        public function testChangingPlacementKeepsTheSelectedSourceSettings(): void
        {
            $source = new AudioSource(new GameObject('Cabin'), 12);
            $world = new SpatialAudio(SpatialMode::World, 2, 180, DistanceRolloff::Inverse, .625, .25);
            $unplaced = new SpatialAudio(SpatialMode::NonPositional, 2, 180, DistanceRolloff::Inverse, doppler: .25);
            foreach ([$world, $unplaced, new SpatialAudio(SpatialMode::Planar), $world] as $settings) {
                $source->spatial = $settings;
                self::assertEquals($settings, $source->spatial);
            }
        }

        public function testSessionAndIndividualVolumesAreIndependent(): void
        {
            $listener = new AudioListener(new GameObject('Cockpit'), 8);
            self::assertSame(1.0, AudioListener::getVolume());
            self::assertSame(1.0, $listener->volume);
            AudioListener::setVolume(.4);
            $listener->volume = 2;
            self::assertSame(1.0, $listener->volume);
            $listener->volume = -1;
            self::assertSame(0.0, $listener->volume);
            self::assertSame(.4, AudioListener::getVolume());
        }

        public function testStaleListenerCannotChangeSessionGain(): void
        {
            $listener = new AudioListener(new GameObject('Detached'), 0);
            try {
                $listener->volume = 0;
                self::fail('A detached listener accepted a volume change.');
            } catch (RuntimeException) {
                self::assertSame(1.0, AudioListener::getVolume());
            }
        }

        public function testCloseDistancesThatRemainDistinctKeepTheirAuthoredPrecision(): void
        {
            $settings = new SpatialAudio(SpatialMode::World, 100.0, 100.00001);
            self::assertSame(100.00001, $settings->farDistance);
        }

        /** @return iterable<string, array{array<string, mixed>}> */
        public static function invalidSettings(): iterable
        {
            yield 'inverted' => [['nearDistance' => 101.0]];
            yield 'empty' => [['nearDistance' => 100.0]];
            yield 'negative' => [['nearDistance' => -1.0]];
            yield 'infinite' => [['farDistance' => INF]];
            yield 'subnormal radius' => [['nearDistance' => 1e-41]];
            yield 'overflowing radius' => [['farDistance' => 1e64]];
            yield 'same runtime radius' => [['nearDistance' => 100.0, 'farDistance' => 100.000001]];
            yield 'nan' => [['doppler' => NAN]];
            yield 'ratio' => [['mode' => SpatialMode::World, 'blend' => 1.1]];
            yield 'planar blend' => [['mode' => SpatialMode::Planar, 'blend' => .4]];
        }

        /** @param array<string, mixed> $arguments */
        #[DataProvider('invalidSettings')]
        public function testInvalidSettingsFailBeforeCallingTheRuntime(array $arguments): void
        {
            $this->expectException(InvalidArgumentException::class);
            new SpatialAudio(...$arguments);
        }
    }
}
