<?php

declare(strict_types=1);

namespace {
    function lenga_internal_sprite_renderer_get_state(int $componentId): array
    {
        return $GLOBALS['lenga_test_sprite_sizes'][$componentId] ?? [];
    }

    function lenga_internal_sprite_renderer_set_fixed_size(int $componentId, bool $fixedSize): bool
    {
        $GLOBALS['lenga_test_sprite_sizes'][$componentId] = ['fixedSize' => $fixedSize];
        return true;
    }
}

namespace Lenga\Engine\Tests\Core {
    use Lenga\Engine\Core\GameObject;
    use Lenga\Engine\Core\SpriteRenderer;
    use PHPUnit\Framework\TestCase;

    final class SpriteFixedSizeTest extends TestCase
    {
        protected function tearDown(): void
        {
            unset($GLOBALS['lenga_test_sprite_sizes']);
        }

        public function testFixedSizeIsOptInForEachRenderer(): void
        {
            $first = new SpriteRenderer(new GameObject('First'), 12);
            $second = new SpriteRenderer(new GameObject('Second'), 13);
            self::assertFalse($first->fixedSize);
            $first->fixedSize = true;
            self::assertTrue($first->fixedSize);
            self::assertFalse($second->fixedSize);
            $first->fixedSize = false;
            self::assertFalse($first->fixedSize);
        }
    }
}
