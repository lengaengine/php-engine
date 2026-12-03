<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Core\CubeRenderer;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Renderer;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * A component reads the Transform of its GameObject, and the deprecated
 * colour shortcut on renderers names the release that removes it.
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
        $attributes = (new ReflectionMethod(Renderer::class, 'setColor'))->getAttributes(\Deprecated::class);

        self::assertCount(1, $attributes);
        $deprecated = $attributes[0]->newInstance();
        self::assertSame('0.9.0', $deprecated->since);
        self::assertStringContainsString('removed in Lenga 0.11.0', (string) $deprecated->message);
    }
}
