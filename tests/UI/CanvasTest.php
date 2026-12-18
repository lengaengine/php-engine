<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/NativeUiTestDoubles.php';

    /**
     * @return array<string, mixed>|false
     */
    function lenga_internal_ui_canvas_get_state(int $canvasId): array|false
    {
        return $GLOBALS['lenga_ui_test_state']['canvases'][$canvasId] ?? false;
    }

    function lenga_internal_ui_canvas_set_scale_mode(int $canvasId, string $scaleMode): bool
    {
        return lenga_ui_test_record('scale_mode', $canvasId, $scaleMode);
    }

    function lenga_internal_ui_canvas_set_scale_factor(int $canvasId, float $value): bool
    {
        return lenga_ui_test_record('scale_factor', $canvasId, $value);
    }

    function lenga_internal_ui_canvas_set_navigation_wrap(int $canvasId, string $navigationWrap): bool
    {
        return lenga_ui_test_record('navigation_wrap', $canvasId, $navigationWrap);
    }
}

namespace Lenga\Engine\Tests\UI {
    use Lenga\Engine\Enumerations\CanvasScaleMode;
    use Lenga\Engine\Enumerations\NavigationWrap;
    use Lenga\Engine\UI\Canvas;
    use PHPUnit\Framework\TestCase;

    final class CanvasTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_ui_test_state'] = ['canvases' => [], 'elements' => [], 'calls' => []];
        }

        /**
         * @param array<string, mixed> $state
         */
        private function makeCanvas(array $state = []): Canvas
        {
            $GLOBALS['lenga_ui_test_state']['canvases'][3] = ['id' => 3, 'name' => 'HUD'] + $state;
            // The test doubles record a call as handled when the id is known.
            $GLOBALS['lenga_ui_test_state']['elements'][3] = ['id' => 3];

            return Canvas::fromNativeLookupData(['id' => 3, 'name' => 'HUD']);
        }

        public function testScaleModeAndFactorReadFromNativeState(): void
        {
            $canvas = $this->makeCanvas(['scaleMode' => 'ConstantPixelSize', 'scaleFactor' => 2.0]);

            self::assertSame(CanvasScaleMode::ConstantPixelSize, $canvas->scaleMode);
            self::assertSame(2.0, $canvas->scaleFactor);
        }

        public function testCanvasesWithoutAScaleModeScaleWithTheScreen(): void
        {
            $canvas = $this->makeCanvas();

            self::assertSame(CanvasScaleMode::ScaleWithScreenSize, $canvas->scaleMode);
            self::assertSame(1.0, $canvas->scaleFactor);
        }

        public function testAnUnknownScaleModeReadsAsScaleWithScreenSize(): void
        {
            self::assertSame(
                CanvasScaleMode::ScaleWithScreenSize,
                $this->makeCanvas(['scaleMode' => 'ConstantPhysicalSize'])->scaleMode,
            );
        }

        public function testSettingScaleModeAndFactorCallsTheEngine(): void
        {
            $canvas = $this->makeCanvas();

            $canvas->scaleMode = CanvasScaleMode::ConstantPixelSize;
            $canvas->scaleFactor = 1.5;

            self::assertSame(
                [['scale_mode', 3, 'ConstantPixelSize'], ['scale_factor', 3, 1.5]],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }

        public function testNavigationWrapsByDefault(): void
        {
            self::assertSame(NavigationWrap::Wrap, $this->makeCanvas()->navigationWrap);
            self::assertSame(NavigationWrap::Wrap, $this->makeCanvas(['navigationWrap' => 'Loop'])->navigationWrap);
            self::assertSame(NavigationWrap::Stop, $this->makeCanvas(['navigationWrap' => 'Stop'])->navigationWrap);
        }

        public function testSettingNavigationWrapCallsTheEngine(): void
        {
            $canvas = $this->makeCanvas();

            $canvas->navigationWrap = NavigationWrap::Stop;

            self::assertSame([['navigation_wrap', 3, 'Stop']], $GLOBALS['lenga_ui_test_state']['calls']);
        }
    }
}
