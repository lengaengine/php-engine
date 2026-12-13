<?php

declare(strict_types=1);

namespace {
    function lenga_internal_ui_element_get_layout(int $id, string $part): ?array
    {
        return $GLOBALS['lenga_layout_test'][$id][$part] ?? null;
    }

    function lenga_internal_ui_element_set_layout(int $id, string $part, string $layout): bool
    {
        if (!isset($GLOBALS['lenga_layout_test'][$id])) {
            return false;
        }

        $GLOBALS['lenga_layout_test'][$id][$part] = json_decode($layout, true, flags: JSON_THROW_ON_ERROR);

        return true;
    }

    function lenga_internal_ui_element_get_layout_bounds(int $id): ?array
    {
        return $GLOBALS['lenga_layout_test'][$id]['bounds'] ?? null;
    }
}

namespace Lenga\Engine\Tests\UI {
    use Lenga\Engine\Exceptions\LengaRuntimeException;
    use Lenga\Engine\UI\UIElement;
    use Lenga\Engine\UI\UILayoutAlignment;
    use Lenga\Engine\UI\UILayoutAxis;
    use Lenga\Engine\UI\UILayoutElement;
    use Lenga\Engine\UI\UILayoutGridConstraint;
    use Lenga\Engine\UI\UILayoutGroup;
    use Lenga\Engine\UI\UILayoutMode;
    use Lenga\Engine\UI\UILayoutPadding;
    use PHPUnit\Framework\TestCase;

    final class UILayoutTest extends TestCase
    {
        private const int ID = 91;

        protected function setUp(): void
        {
            UIElement::releaseNativeElements([self::ID]);
            $GLOBALS['lenga_layout_test'] = [self::ID => ['group' => [], 'element' => []]];
        }

        protected function tearDown(): void
        {
            UIElement::releaseNativeElements([self::ID]);
            unset($GLOBALS['lenga_layout_test']);
        }

        private function element(): UIElement
        {
            return UIElement::fromNativeLookupData([
                'id' => self::ID, 'name' => 'Score Table', 'type' => 'Image', 'canvasId' => 5,
            ]);
        }

        public function testGroupSettingsRoundTripThroughTheEngine(): void
        {
            $element = $this->element();
            self::assertSame(UILayoutMode::None, $element->layoutGroup->mode);
            $group = new UILayoutGroup(
                mode: UILayoutMode::Vertical,
                padding: new UILayoutPadding(left: 12.0, bottom: 4.0),
                verticalSpacing: 8.0,
                horizontalAlignment: UILayoutAlignment::Center,
                controlWidth: false,
            );
            $element->layoutGroup = $group;

            self::assertEquals($group, $element->layoutGroup);
            self::assertSame(['x' => 0, 'y' => 8], $GLOBALS['lenga_layout_test'][self::ID]['group']['spacing']);
        }

        public function testChildOverridesAndEffectiveBoundsAreIndependent(): void
        {
            $element = $this->element();
            $axis = new UILayoutAxis(minimum: 0.0, preferred: 125.0, flexible: 2.0);
            $override = new UILayoutElement(width: $axis, ignoreLayout: true);
            $element->layoutElement = $override;

            self::assertEquals($override, $element->layoutElement);
            self::assertNull($element->layoutElement->height->minimum);
            self::assertNull($element->getLayoutBounds());
            $bounds = ['x' => 10.0, 'y' => 22.0, 'width' => 160.0, 'height' => 25.0];
            $GLOBALS['lenga_layout_test'][self::ID]['bounds'] = $bounds;
            self::assertSame($bounds, $element->getLayoutBounds());
        }

        public function testGridSettingsRoundTripThroughTheEngine(): void
        {
            $element = $this->element();
            $grid = new UILayoutGroup(
                mode: UILayoutMode::Grid,
                horizontalSpacing: 6.0,
                verticalSpacing: 8.0,
                cellWidth: 48.0,
                cellHeight: 32.0,
                gridConstraint: UILayoutGridConstraint::FixedRows,
                constraintCount: 3,
            );
            $element->layoutGroup = $grid;

            self::assertEquals($grid, $element->layoutGroup);
            self::assertSame(['x' => 48, 'y' => 32], $GLOBALS['lenga_layout_test'][self::ID]['group']['cellSize']);
        }

        public function testRejectedLayoutReportsTheEngineError(): void
        {
            $element = $this->element();
            unset($GLOBALS['lenga_layout_test'][self::ID]);

            $this->expectException(LengaRuntimeException::class);
            $element->layoutGroup = new UILayoutGroup();
        }
    }
}
