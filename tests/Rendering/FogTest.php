<?php

declare(strict_types=1);

namespace {
    /** @return array<string, mixed>|null */
    function lenga_internal_fog_get_settings(): ?array
    {
        return $GLOBALS['lenga_fog_test_settings'];
    }

    /** @param array<string, mixed> $changes */
    function lenga_internal_fog_set_settings(array $changes): bool
    {
        $GLOBALS['lenga_fog_test_changes'][] = $changes;
        if ($GLOBALS['lenga_fog_test_settings'] === null) {
            return false;
        }
        $GLOBALS['lenga_fog_test_settings'] = array_replace($GLOBALS['lenga_fog_test_settings'], $changes);
        return true;
    }
}

namespace Lenga\Engine\Tests\Rendering {
    use Lenga\Engine\Core\Color;
    use Lenga\Engine\Enumerations\FogMode;
    use Lenga\Engine\Rendering\Fog;
    use PHPUnit\Framework\TestCase;

    final class FogTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_fog_test_settings'] = [
                'enabled' => true, 'mode' => 'Exponential', 'color' => ['r' => 132, 'g' => 141, 'b' => 155, 'a' => 255],
                'density' => 0.01, 'start' => 10.0, 'end' => 100.0, 'height' => 0.0,
                'heightDensity' => 0.0, 'skyAffect' => 1.0,
            ];
            $GLOBALS['lenga_fog_test_changes'] = [];
        }

        public function testPartialUpdatePreservesZeroAndFalseAndLeavesUnspecifiedSettingsAlone(): void
        {
            $before = Fog::getSettings();
            self::assertNotNull($before);
            self::assertTrue(Fog::update(
                enabled: false,
                mode: FogMode::Linear,
                color: Color::fromRGBA(1, 2, 3),
                start: 0.0,
                skyAffect: 0.0,
            ));
            self::assertSame([[
                'enabled' => false,
                'mode' => 'Linear',
                'color' => ['r' => 1, 'g' => 2, 'b' => 3, 'a' => 255],
                'start' => 0.0,
                'skyAffect' => 0.0,
            ]], $GLOBALS['lenga_fog_test_changes']);
            $after = Fog::getSettings();
            self::assertNotNull($after);
            self::assertTrue($before->enabled);
            self::assertSame(FogMode::Exponential, $before->mode);
            self::assertFalse($after->enabled);
            self::assertSame(FogMode::Linear, $after->mode);
            self::assertSame($before->end, $after->end);
            self::assertSame(0.0, $after->skyAffect);
        }

        public function testNoSceneAndEmptyUpdate(): void
        {
            self::assertFalse(Fog::update());
            self::assertSame([], $GLOBALS['lenga_fog_test_changes']);
            $GLOBALS['lenga_fog_test_settings'] = null;
            self::assertNull(Fog::getSettings());
            self::assertFalse(Fog::update(enabled: true));
        }
    }
}
