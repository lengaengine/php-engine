<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Core\CubeRenderer;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Renderer;
use PHPUnit\Framework\TestCase;

/**
 * Component Transform access and the renderer API surface.
 */
final class ComponentTransformTest extends TestCase
{
    public function testAComponentReadsItsGameObjectTransform(): void
    {
        $gameObject = new GameObject('Owner');
        $renderer = new CubeRenderer($gameObject, 7);

        self::assertSame($gameObject->transform, $renderer->transform);
    }

    public function testSetColorIsRemovedInLenga0110(): void
    {
        self::assertFalse(method_exists(Renderer::class, 'setColor'));
        self::assertFalse(method_exists(CubeRenderer::class, 'setColor'));
    }
}
