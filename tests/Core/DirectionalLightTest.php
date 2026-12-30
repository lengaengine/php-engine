<?php

declare(strict_types=1);

namespace {
    /** @return array<string, mixed> */
    function lenga_internal_directional_light_get_state(int $id): array
    {
        return $GLOBALS['lenga_directional_light_test_state'][$id] ?? [];
    }

    function lenga_internal_directional_light_set_shadow_distance(int $id, float $value): bool
    {
        $GLOBALS['lenga_directional_light_test_state'][$id]['shadowDistance'] = $value;
        return true;
    }
}

namespace Lenga\Engine\Tests\Core {
    use Lenga\Engine\Core\DirectionalLight;
    use Lenga\Engine\Core\GameObject;
    use Lenga\Engine\Enumerations\ShadowCascadeCount;
    use PHPUnit\Framework\TestCase;
    use ReflectionNamedType;
    use ReflectionProperty;

    final class DirectionalLightTest extends TestCase
    {
        public function testDirectionalLightExposesItsShadowSettingsWithTheTypesTheEngineReads(): void
        {
            $expected = [
                'shadowsEnabled' => 'bool',
                'shadowStrength' => 'float',
                'shadowDistance' => 'float',
                'shadowDepthBias' => 'float',
                'shadowNormalBias' => 'float',
                'softShadows' => 'bool',
            ];

            foreach ($expected as $name => $type) {
                $propertyType = (new ReflectionProperty(DirectionalLight::class, $name))->getType();
                self::assertInstanceOf(ReflectionNamedType::class, $propertyType, $name);
                self::assertSame($type, $propertyType->getName(), $name);
            }
        }

        public function testTheCascadesAreProjectSettingsNotLightProperties(): void
        {
            foreach (['shadowCascadeCount', 'shadowCascadeSplits', 'shadowCascade2Split', 'shadowCascadeBlend'] as $name) {
                self::assertFalse(property_exists(DirectionalLight::class, $name), $name);
            }
        }

        public function testCascadeCountsAreTheCountsTheEngineDraws(): void
        {
            self::assertSame([1, 2, 4], array_map(
                static fn (ShadowCascadeCount $count): int => $count->value,
                ShadowCascadeCount::cases(),
            ));
        }

        public function testSettingTheOldShadowSizeSetsHowFarShadowsReach(): void
        {
            $GLOBALS['lenga_directional_light_test_state'] = [];
            $light = new DirectionalLight(new GameObject('Sun'), 71);
            self::assertSame(50.0, $light->shadowProjectionSize);

            $light->shadowProjectionSize = 46.0;

            self::assertSame(46.0, $light->shadowDistance);
            self::assertSame(46.0, $light->shadowProjectionSize);
        }

        public function testTheOldShadowSizeAndBiasAreDeprecated(): void
        {
            foreach (['shadowBias', 'shadowProjectionSize'] as $name) {
                $comment = (string) (new ReflectionProperty(DirectionalLight::class, $name))->getDocComment();
                self::assertStringContainsString('@deprecated', $comment, $name);
            }
        }
    }
}
