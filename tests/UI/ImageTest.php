<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/NativeUiTestDoubles.php';

    lenga_ui_test_declare_setters('image', ['scale_mode']);
}

namespace Lenga\Engine\Tests\UI {
    use Lenga\Engine\Enumerations\ImageScaleMode;
    use Lenga\Engine\UI\Image;
    use Lenga\Engine\UI\UIElement;
    use PHPUnit\Framework\TestCase;

    final class ImageTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_ui_test_state'] = ['nextId' => 40, 'elements' => [], 'calls' => [], 'created' => []];
            UIElement::releaseNativeElements([14]);
        }

        private function makeImage(array $state = []): Image
        {
            $GLOBALS['lenga_ui_test_state']['elements'][14] = ['id' => 14, 'type' => 'Image', 'name' => 'Background'] + $state;

            $image = UIElement::fromNativeLookupData(['id' => 14, 'type' => 'Image', 'name' => 'Background', 'canvasId' => 3]);
            self::assertInstanceOf(Image::class, $image);

            return $image;
        }

        public function testScaleModeDefaultsToStretch(): void
        {
            self::assertSame(ImageScaleMode::Stretch, $this->makeImage()->scaleMode);
        }

        public function testScaleModeReadsTheEngineState(): void
        {
            self::assertSame(ImageScaleMode::Fit, $this->makeImage(['scaleMode' => 'Fit'])->scaleMode);
            self::assertSame(ImageScaleMode::Cover, $this->makeImage(['scaleMode' => 'Cover'])->scaleMode);
        }

        public function testAnUnknownScaleModeReadsAsStretch(): void
        {
            self::assertSame(ImageScaleMode::Stretch, $this->makeImage(['scaleMode' => 'Tile'])->scaleMode);
        }

        public function testAssigningScaleModeSendsTheModeToTheEngine(): void
        {
            $image = $this->makeImage();

            $image->scaleMode = ImageScaleMode::Cover;
            $image->scaleMode = ImageScaleMode::Fit;
            $image->scaleMode = ImageScaleMode::Stretch;

            self::assertSame(
                [['scale_mode', 14, 'Cover'], ['scale_mode', 14, 'Fit'], ['scale_mode', 14, 'Stretch']],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }
    }
}
