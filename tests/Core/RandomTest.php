<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\Random;
use PHPUnit\Framework\TestCase;

final class RandomTest extends TestCase
{
    public function testColorsAreOpaqueByDefaultAndRepeatWithTheSameSeed(): void
    {
        Random::setSeed(1234);
        $first = Random::colorHsv();
        $second = Random::colorHsv();

        self::assertSame(1.0, $first->a);
        self::assertSame(1.0, $second->a);
        self::assertNotSame($first->toNormalizedRGBA(), $second->toNormalizedRGBA());

        Random::setSeed(1234);
        self::assertSame($first->toNormalizedRGBA(), Random::colorHsv()->toNormalizedRGBA());
        self::assertSame($second->toNormalizedRGBA(), Random::colorHsv()->toNormalizedRGBA());
    }

    public function testColorConsumesTheGameplaySequenceWithinEachRange(): void
    {
        Random::setSeed(42);
        $expected = Color::fromHsv(
            Random::rangeFloat(350.0, 370.0),
            Random::rangeFloat(80.0, 100.0),
            Random::rangeFloat(70.0, 90.0),
            Random::rangeFloat(0.25, 0.75),
        );
        $next = Random::rangeFloat(0.0, 1.0);

        Random::setSeed(42);
        $actual = Random::colorHsv(
            hueMin: 350.0,
            hueMax: 370.0,
            saturationMin: 100.0,
            saturationMax: 80.0,
            valueMin: 70.0,
            valueMax: 90.0,
            alphaMin: 0.25,
            alphaMax: 0.75,
        );

        self::assertSame($expected->toNormalizedRGBA(), $actual->toNormalizedRGBA());
        self::assertSame($next, Random::rangeFloat(0.0, 1.0));
    }

    public function testFixedRangesDoNotAdvanceTheSeededSequence(): void
    {
        Random::setSeed(77);
        $next = Random::rangeInt(1, 6);

        Random::setSeed(77);
        $color = Random::colorHsv(240.0, 240.0, 100.0, 100.0, 50.0, 50.0, 0.375, 0.375);

        self::assertSame(['r' => 0.0, 'g' => 0.0, 'b' => 0.5, 'a' => 0.375], $color->toNormalizedRGBA());
        self::assertSame($next, Random::rangeInt(1, 6));
    }
}
