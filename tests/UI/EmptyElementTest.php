<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/NativeUiTestDoubles.php';

    function lenga_internal_ui_canvas_create_empty(int $canvasId, string $name, ?int $parentId = null): array|false
    {
        $state = &$GLOBALS['lenga_ui_test_state'];
        $id = ++$state['nextId'];
        $state['created'][] = compact('canvasId', 'name', 'parentId');

        return $state['elements'][$id] = ['type' => 'Empty'] + compact('id', 'name', 'canvasId');
    }
}

namespace Lenga\Engine\Tests\UI {
    use Lenga\Engine\UI\Canvas;
    use Lenga\Engine\UI\EmptyElement;
    use Lenga\Engine\UI\UIElement;
    use PHPUnit\Framework\TestCase;

    final class EmptyElementTest extends TestCase
    {
        public function testRootAndNestedContainersKeepTheirNativeIdentities(): void
        {
            $GLOBALS['lenga_ui_test_state'] = ['nextId' => 800, 'elements' => [], 'created' => []];
            $canvas = Canvas::fromNativeLookupData(['id' => 80, 'name' => 'HUD']);
            $root = $canvas->createEmpty('Table');
            $row = $root->createEmpty('Row');
            self::assertInstanceOf(EmptyElement::class, $row);
            self::assertFalse($row->isFocused());
            self::assertSame($row, UIElement::fromNativeLookupData($GLOBALS['lenga_ui_test_state']['elements'][802]));
            self::assertSame([
                ['canvasId' => 80, 'name' => 'Table', 'parentId' => null],
                ['canvasId' => 80, 'name' => 'Row', 'parentId' => 801],
            ], $GLOBALS['lenga_ui_test_state']['created']);
        }
    }
}
