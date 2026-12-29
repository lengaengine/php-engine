<?php

declare(strict_types=1);

namespace {
    function lenga_internal_camera_get_aspect(int $componentId): float|false
    {
        $GLOBALS['lenga_camera_viewport_test_state']['calls'][] = ['camera_get_aspect', $componentId];

        return $GLOBALS['lenga_camera_viewport_test_state']['aspect'];
    }

    /**
     * @return array{x: float, y: float, z: float}|false
     */
    function lenga_internal_camera_viewport_to_world_point(int $componentId, float $x, float $y, float $z): array|false
    {
        $GLOBALS['lenga_camera_viewport_test_state']['calls'][] = ['camera_viewport_to_world_point', $componentId, $x, $y, $z];

        return $GLOBALS['lenga_camera_viewport_test_state']['world'];
    }
}

namespace Lenga\Engine\Tests\Core {
    use Lenga\Engine\Core\Camera;
    use Lenga\Engine\Core\GameObject;
    use Lenga\Engine\Core\Vector3;
    use Lenga\Engine\Exceptions\LengaRuntimeException;
    use PHPUnit\Framework\TestCase;
    use ReflectionClass;
    use ReflectionMethod;
    use ReflectionNamedType;
    use ReflectionProperty;

    final class CameraViewportTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_camera_viewport_test_state'] = ['calls' => [], 'aspect' => false, 'world' => false];
        }

        public function testAspectIsTheEnginesLiveValue(): void
        {
            $camera = $this->camera(71);

            $GLOBALS['lenga_camera_viewport_test_state']['aspect'] = 16.0 / 9.0;
            self::assertSame(16.0 / 9.0, $camera->aspect);

            $GLOBALS['lenga_camera_viewport_test_state']['aspect'] = 21.5 / 9.0;
            self::assertSame(21.5 / 9.0, $camera->aspect);

            self::assertSame(
                [['camera_get_aspect', 71], ['camera_get_aspect', 71]],
                $GLOBALS['lenga_camera_viewport_test_state']['calls'],
            );
        }

        public function testAspectIsAReadOnlyFloat(): void
        {
            $property = new ReflectionProperty(Camera::class, 'aspect');
            $type = $property->getType();

            self::assertTrue($property->isPublic());
            self::assertTrue($property->isVirtual());
            self::assertTrue($property->hasHook(\PropertyHookType::Get));
            self::assertFalse($property->hasHook(\PropertyHookType::Set));
            self::assertInstanceOf(ReflectionNamedType::class, $type);
            self::assertSame('float', $type->getName());
        }

        public function testAspectOfACameraNoLongerInTheGameThrows(): void
        {
            $this->expectException(LengaRuntimeException::class);

            $this->camera(71)->aspect;
        }

        public function testViewportToWorldPointPassesThePointAndWrapsTheWorldPoint(): void
        {
            $GLOBALS['lenga_camera_viewport_test_state']['world'] = ['x' => 17.75, 'y' => -2.5, 'z' => 0.0];

            $world = $this->camera(71)->viewportToWorldPoint(new Vector3(1.0, 0.5, 10.0));

            self::assertSame([17.75, -2.5, 0.0], [$world->x, $world->y, $world->z]);
            self::assertSame(
                [['camera_viewport_to_world_point', 71, 1.0, 0.5, 10.0]],
                $GLOBALS['lenga_camera_viewport_test_state']['calls'],
            );
        }

        public function testViewportToWorldPointWithoutAViewThrows(): void
        {
            $this->expectException(LengaRuntimeException::class);

            $this->camera(71)->viewportToWorldPoint(new Vector3(0.5, 0.5, 10.0));
        }

        public function testViewportToWorldPointTakesAndReturnsAVector3(): void
        {
            $method = new ReflectionMethod(Camera::class, 'viewportToWorldPoint');
            $parameters = $method->getParameters();
            $returnType = $method->getReturnType();

            self::assertCount(1, $parameters);
            self::assertSame('point', $parameters[0]->getName());
            self::assertSame(Vector3::class, (string) $parameters[0]->getType());
            self::assertInstanceOf(ReflectionNamedType::class, $returnType);
            self::assertSame(Vector3::class, $returnType->getName());
        }

        private function camera(int $componentId): Camera
        {
            $gameObject = (new ReflectionClass(GameObject::class))->newInstanceWithoutConstructor();

            return new Camera($gameObject, $componentId);
        }
    }
}
