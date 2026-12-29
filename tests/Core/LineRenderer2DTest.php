<?php

declare(strict_types=1);

namespace {
    if (!function_exists('lenga_internal_line_renderer2d_get_state')) {
        /** @return array<string, mixed> */
        function lenga_internal_line_renderer2d_get_state(int $componentId): array
        {
            return $GLOBALS['lenga_line_renderer2d_test'][$componentId] ?? [];
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_positions')) {
        /** @param list<float> $coordinates */
        function lenga_internal_line_renderer2d_set_positions(int $componentId, array $coordinates): bool
        {
            $positions = [];
            for ($index = 0; $index + 1 < count($coordinates); $index += 2) {
                $positions[] = ['x' => $coordinates[$index], 'y' => $coordinates[$index + 1]];
            }
            $GLOBALS['lenga_line_renderer2d_test_calls'][] = ['set_positions', $coordinates];
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['positions'] = $positions;
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['positionCount'] = count($positions);
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_position')) {
        function lenga_internal_line_renderer2d_set_position(int $componentId, int $index, float $x, float $y): bool
        {
            if (!isset($GLOBALS['lenga_line_renderer2d_test'][$componentId]['positions'][$index])) {
                return false;
            }
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['positions'][$index] = ['x' => $x, 'y' => $y];
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_use_world_space')) {
        function lenga_internal_line_renderer2d_set_use_world_space(int $componentId, bool $value): bool
        {
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['useWorldSpace'] = $value;
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_start_width')) {
        function lenga_internal_line_renderer2d_set_start_width(int $componentId, float $value): bool
        {
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['startWidth'] = max(0.0, $value);
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_end_width')) {
        function lenga_internal_line_renderer2d_set_end_width(int $componentId, float $value): bool
        {
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['endWidth'] = max(0.0, $value);
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_start_color')) {
        function lenga_internal_line_renderer2d_set_start_color(int $componentId, int $r, int $g, int $b, int $a): bool
        {
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['startColor'] = ['r' => $r, 'g' => $g, 'b' => $b, 'a' => $a];
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_end_color')) {
        function lenga_internal_line_renderer2d_set_end_color(int $componentId, int $r, int $g, int $b, int $a): bool
        {
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['endColor'] = ['r' => $r, 'g' => $g, 'b' => $b, 'a' => $a];
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_texture_path')) {
        function lenga_internal_line_renderer2d_set_texture_path(int $componentId, string $value): bool
        {
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['texturePath'] = $value;
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_texture_mode')) {
        function lenga_internal_line_renderer2d_set_texture_mode(int $componentId, string $value): bool
        {
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['textureMode'] = $value;
            return true;
        }
    }

    if (!function_exists('lenga_internal_line_renderer2d_set_texture_offset')) {
        function lenga_internal_line_renderer2d_set_texture_offset(int $componentId, float $x, float $y): bool
        {
            $GLOBALS['lenga_line_renderer2d_test'][$componentId]['textureOffset'] = ['x' => $x, 'y' => $y];
            return true;
        }
    }
}

namespace Lenga\Engine\Tests\Core {
    use InvalidArgumentException;
    use Lenga\Engine\Core\Color;
    use Lenga\Engine\Core\GameObject;
    use Lenga\Engine\Core\LineRenderer2D;
    use Lenga\Engine\Core\Vector2;
    use Lenga\Engine\Core\Vector3;
    use Lenga\Engine\Enumerations\LineTextureMode;
    use PHPUnit\Framework\TestCase;
    use ReflectionClass;

    final class LineRenderer2DTest extends TestCase
    {
        private const int COMPONENT_ID = 77;

        protected function setUp(): void
        {
            $GLOBALS['lenga_line_renderer2d_test'] = [self::COMPONENT_ID => []];
            $GLOBALS['lenga_line_renderer2d_test_calls'] = [];
        }

        private function makeLine(): LineRenderer2D
        {
            $gameObject = (new ReflectionClass(GameObject::class))->newInstanceWithoutConstructor();

            return new LineRenderer2D($gameObject, self::COMPONENT_ID);
        }

        public function testTextureModeValuesAreTheNamesTheEngineReads(): void
        {
            self::assertSame(['Stretch', 'Tile'], array_map(
                static fn (LineTextureMode $mode): string => $mode->value,
                LineTextureMode::cases(),
            ));
        }

        public function testUnsetStateReadsAsTheDefaults(): void
        {
            $line = $this->makeLine();

            self::assertSame([], $line->positions);
            self::assertSame(0, $line->positionCount);
            self::assertFalse($line->useWorldSpace);
            self::assertSame(0.1, $line->startWidth);
            self::assertSame(0.1, $line->endWidth);
            self::assertSame(LineTextureMode::Stretch, $line->textureMode);
            self::assertSame('', $line->texturePath);
            self::assertSame(0.0, $line->textureOffset->x);
            self::assertSame(0.0, $line->textureOffset->y);
        }

        public function testSetPositionsSendsEveryPointInOneCall(): void
        {
            $line = $this->makeLine();

            $line->setPositions([new Vector2(0.0, 0.0), new Vector3(1.5, -2.0, 9.0), new Vector2(3.0, 0.25)]);

            self::assertSame(
                [['set_positions', [0.0, 0.0, 1.5, -2.0, 3.0, 0.25]]],
                $GLOBALS['lenga_line_renderer2d_test_calls'],
            );
            self::assertSame(3, $line->positionCount);
            $positions = $line->positions;
            self::assertContainsOnlyInstancesOf(Vector2::class, $positions);
            self::assertSame(1.5, $positions[1]->x);
            self::assertSame(-2.0, $positions[1]->y);
        }

        public function testAssigningPositionsReplacesThePoints(): void
        {
            $line = $this->makeLine();

            $line->positions = [new Vector2(-1.0, 0.0), new Vector2(1.0, 0.0)];

            self::assertSame(2, $line->positionCount);
            self::assertSame(1.0, $line->positions[1]->x);
        }

        public function testSetPositionMovesOnePointAndReportsAMissingIndex(): void
        {
            $line = $this->makeLine();
            $line->setPositions([new Vector2(0.0, 0.0), new Vector2(1.0, 0.0)]);

            self::assertTrue($line->setPosition(1, new Vector2(2.0, 3.0)));
            self::assertSame(3.0, $line->positions[1]->y);
            self::assertFalse($line->setPosition(5, new Vector2(0.0, 0.0)));
        }

        public function testSetPositionsRejectsAnythingButVectors(): void
        {
            $line = $this->makeLine();

            $this->expectException(InvalidArgumentException::class);
            $line->setPositions([new Vector2(0.0, 0.0), [1.0, 2.0]]);
        }

        public function testSetPositionsRejectsAKeyedArray(): void
        {
            $line = $this->makeLine();

            $this->expectException(InvalidArgumentException::class);
            $line->setPositions(['start' => new Vector2(0.0, 0.0), 'end' => new Vector2(1.0, 0.0)]);
        }

        public function testPropertiesRoundTripThroughTheEngine(): void
        {
            $line = $this->makeLine();

            $line->useWorldSpace = true;
            $line->startWidth = 0.5;
            $line->endWidth = -1.0;
            $line->startColor = Color::fromRGBAArray(['r' => 255, 'g' => 128, 'b' => 0, 'a' => 255]);
            $line->endColor = Color::fromRGBAArray(['r' => 0, 'g' => 0, 'b' => 255, 'a' => 64]);
            $line->texturePath = 'Textures/bolt.png';
            $line->textureMode = LineTextureMode::Tile;
            $line->textureOffset = new Vector2(0.25, -0.5);

            self::assertTrue($line->useWorldSpace);
            self::assertSame(0.5, $line->startWidth);
            self::assertSame(0.0, $line->endWidth);
            self::assertSame(['r' => 255, 'g' => 128, 'b' => 0, 'a' => 255], $line->startColor->toRGBA());
            self::assertSame(['r' => 0, 'g' => 0, 'b' => 255, 'a' => 64], $line->endColor->toRGBA());
            self::assertSame('Textures/bolt.png', $line->texturePath);
            self::assertSame(LineTextureMode::Tile, $line->textureMode);
            self::assertSame(0.25, $line->textureOffset->x);
            self::assertSame(-0.5, $line->textureOffset->y);
        }
    }
}
