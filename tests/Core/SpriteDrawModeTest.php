<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Core\SpriteRenderer;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Enumerations\SpriteDrawMode;
use Lenga\Engine\Enumerations\SpriteWrap;
use Lenga\Engine\Enumerations\TextureWrap;
use PHPUnit\Framework\TestCase;
use ReflectionNamedType;
use ReflectionProperty;

final class SpriteDrawModeTest extends TestCase
{
    public function testDrawModeValuesAreTheNamesTheEngineReads(): void
    {
        self::assertSame(['Simple', 'Tiled'], array_map(
            static fn (SpriteDrawMode $mode): string => $mode->value,
            SpriteDrawMode::cases(),
        ));
    }

    public function testSpriteRendererExposesDrawModeAndTileSize(): void
    {
        $drawMode = (new ReflectionProperty(SpriteRenderer::class, 'drawMode'))->getType();
        $tileSize = (new ReflectionProperty(SpriteRenderer::class, 'tileSize'))->getType();

        self::assertInstanceOf(ReflectionNamedType::class, $drawMode);
        self::assertSame(SpriteDrawMode::class, $drawMode->getName());
        self::assertInstanceOf(ReflectionNamedType::class, $tileSize);
        self::assertSame(Vector2::class, $tileSize->getName());
    }

    public function testWrapValuesAreTheNamesTheEngineReads(): void
    {
        self::assertSame(['By Draw Mode', 'Clamp', 'Repeat'], array_map(
            static fn (SpriteWrap $wrap): string => $wrap->value,
            SpriteWrap::cases(),
        ));
        self::assertSame(['Repeat', 'Clamp', 'Mirror'], array_map(
            static fn (TextureWrap $wrap): string => $wrap->value,
            TextureWrap::cases(),
        ));
    }

    public function testSpriteRendererExposesWrap(): void
    {
        $wrap = (new ReflectionProperty(SpriteRenderer::class, 'wrap'))->getType();

        self::assertInstanceOf(ReflectionNamedType::class, $wrap);
        self::assertSame(SpriteWrap::class, $wrap->getName());
    }
}
