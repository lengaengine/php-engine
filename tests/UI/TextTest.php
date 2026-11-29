<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/NativeUiTestDoubles.php';

    lenga_ui_test_declare_setters('text', ['overflow']);

    /**
     * @return array{x: float, y: float}|false
     */
    function lenga_internal_ui_text_measure(int $elementId, string $text): array|false
    {
        $state = &$GLOBALS['lenga_ui_test_state'];
        $state['calls'][] = ['measure', $elementId, $text];
        if (!isset($state['elements'][$elementId])) {
            return false;
        }

        return ['x' => 9.5 * mb_strlen($text), 'y' => 22.0];
    }
}

namespace Lenga\Engine\Tests\UI {
    use Lenga\Engine\Enumerations\TextOverflow;
    use Lenga\Engine\UI\Text;
    use Lenga\Engine\UI\UIElement;
    use PHPUnit\Framework\TestCase;

    final class TextTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_ui_test_state'] = ['nextId' => 40, 'elements' => [], 'calls' => [], 'created' => []];
            UIElement::releaseNativeElements([12]);
        }

        private function makeText(array $state = []): Text
        {
            $GLOBALS['lenga_ui_test_state']['elements'][12] = ['id' => 12, 'type' => 'Text', 'name' => 'Name'] + $state;

            $text = UIElement::fromNativeLookupData(['id' => 12, 'type' => 'Text', 'name' => 'Name', 'canvasId' => 3]);
            self::assertInstanceOf(Text::class, $text);

            return $text;
        }

        public function testOverflowDefaultsToOverflow(): void
        {
            self::assertSame(TextOverflow::Overflow, $this->makeText()->overflow);
        }

        public function testOverflowReadsTheEngineState(): void
        {
            self::assertSame(TextOverflow::Ellipsis, $this->makeText(['overflow' => 'Ellipsis'])->overflow);
            self::assertSame(TextOverflow::Truncate, $this->makeText(['overflow' => 'Truncate'])->overflow);
        }

        public function testAnUnknownOverflowReadsAsOverflow(): void
        {
            self::assertSame(TextOverflow::Overflow, $this->makeText(['overflow' => 'Wrap'])->overflow);
        }

        public function testAssigningOverflowSendsTheModeToTheEngine(): void
        {
            $text = $this->makeText();

            $text->overflow = TextOverflow::Ellipsis;
            $text->overflow = TextOverflow::Truncate;

            self::assertSame(
                [['overflow', 12, 'Ellipsis'], ['overflow', 12, 'Truncate']],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }

        public function testMeasurementsReadTheEngineState(): void
        {
            $text = $this->makeText(['preferredWidth' => 272.5, 'preferredHeight' => 22.0, 'renderedWidth' => 180.0]);

            self::assertSame(272.5, $text->preferredWidth);
            self::assertSame(22.0, $text->preferredHeight);
            self::assertSame(180.0, $text->renderedWidth);
        }

        public function testMeasurementsDefaultToZero(): void
        {
            $text = $this->makeText();

            self::assertSame(0.0, $text->preferredWidth);
            self::assertSame(0.0, $text->preferredHeight);
            self::assertSame(0.0, $text->renderedWidth);
        }

        public function testMeasurementsAreReadOnly(): void
        {
            $text = $this->makeText();

            $this->expectException(\Error::class);
            $text->renderedWidth = 10.0;
        }

        public function testMeasureReturnsTheEngineSizeWithoutChangingTheText(): void
        {
            $text = $this->makeText(['text' => 'Ada']);

            $size = $text->measure('[GOLD]');

            self::assertSame(57.0, $size->x);
            self::assertSame(22.0, $size->y);
            self::assertSame([['measure', 12, '[GOLD]']], $GLOBALS['lenga_ui_test_state']['calls']);
            self::assertSame('Ada', $text->text);
        }

        public function testMeasureOfAnElementTheEngineDoesNotKnowIsZero(): void
        {
            $text = $this->makeText();
            unset($GLOBALS['lenga_ui_test_state']['elements'][12]);

            $size = $text->measure('Name');

            self::assertSame(0.0, $size->x);
            self::assertSame(0.0, $size->y);
        }
    }
}
