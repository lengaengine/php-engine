<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/NativeUiTestDoubles.php';

    lenga_ui_test_declare_setters('text', ['overflow', 'alignment', 'bold', 'italic', 'underline', 'letter_case', 'letter_spacing', 'fixed_glyph_advance', 'style_path', 'minimum_screen_size', 'vertical_alignment']);

    function lenga_internal_ui_text_revert_to_style(int $elementId): bool
    {
        return lenga_ui_test_record('revert_to_style', $elementId);
    }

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
    use Lenga\Engine\Enumerations\TextAlignment;
    use Lenga\Engine\Enumerations\TextLetterCase;
    use Lenga\Engine\Enumerations\TextOverflow;
    use Lenga\Engine\Enumerations\TextVerticalAlignment;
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

        public function testStyleDefaultsAreWhatASavedTextWithoutThemReadsAs(): void
        {
            $text = $this->makeText();

            self::assertSame(TextAlignment::Left, $text->alignment);
            self::assertFalse($text->bold);
            self::assertFalse($text->italic);
            self::assertFalse($text->underline);
            self::assertSame(TextLetterCase::AsWritten, $text->letterCase);
        }

        public function testStyleReadsTheEngineState(): void
        {
            $text = $this->makeText([
                'alignment' => 'justify',
                'bold' => true,
                'italic' => true,
                'underline' => true,
                'letterCase' => 'Uppercase',
            ]);

            self::assertSame(TextAlignment::Justify, $text->alignment);
            self::assertTrue($text->bold);
            self::assertTrue($text->italic);
            self::assertTrue($text->underline);
            self::assertSame(TextLetterCase::Uppercase, $text->letterCase);
        }

        public function testUnknownStyleNamesReadAsTheDefaults(): void
        {
            $text = $this->makeText(['alignment' => 'middle', 'letterCase' => 'Title']);

            self::assertSame(TextAlignment::Left, $text->alignment);
            self::assertSame(TextLetterCase::AsWritten, $text->letterCase);
        }

        public function testAssigningStyleSendsItToTheEngine(): void
        {
            $text = $this->makeText();

            $text->alignment = TextAlignment::Right;
            $text->bold = true;
            $text->italic = true;
            $text->underline = false;
            $text->letterCase = TextLetterCase::Lowercase;

            self::assertSame(
                [
                    ['alignment', 12, 'right'],
                    ['bold', 12, true],
                    ['italic', 12, true],
                    ['underline', 12, false],
                    ['letter_case', 12, 'Lowercase'],
                ],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }

        public function testMeasureOfAnElementTheEngineDoesNotKnowIsZero(): void
        {
            $text = $this->makeText();
            unset($GLOBALS['lenga_ui_test_state']['elements'][12]);

            $size = $text->measure('Name');

            self::assertSame(0.0, $size->x);
            self::assertSame(0.0, $size->y);
        }

        public function testLetterSpacingDefaultsToZero(): void
        {
            self::assertSame(0.0, $this->makeText()->letterSpacing);
            self::assertSame(0.04, $this->makeText(['letterSpacing' => 0.04])->letterSpacing);
        }

        public function testSettingLetterSpacingSendsItToTheEngine(): void
        {
            $this->makeText()->letterSpacing = 0.04;

            self::assertSame([['letter_spacing', 12, 0.04]], $GLOBALS['lenga_ui_test_state']['calls']);
        }

        public function testFixedGlyphAdvanceIsOptionalAndUsesTheNativeValue(): void
        {
            self::assertSame(0.0, $this->makeText()->fixedGlyphAdvance);
            self::assertSame(0.6, $this->makeText(['fixedGlyphAdvance' => 0.6])->fixedGlyphAdvance);
        }

        public function testFixedGlyphAdvanceUsesTheEngineWithoutChangingTheFont(): void
        {
            $text = $this->makeText();
            $text->fixedGlyphAdvance = 0.65;
            $text->fixedGlyphAdvance = 0.0;

            self::assertSame(
                [['fixed_glyph_advance', 12, 0.65], ['fixed_glyph_advance', 12, 0.0]],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }

        public function testATextWithNoStyleReadsAnEmptyStylePathAndNoMinimumSize(): void
        {
            $text = $this->makeText();

            self::assertSame('', $text->stylePath);
            self::assertSame(0.0, $text->minimumScreenSize);
        }

        public function testStyleValuesReadTheEngineState(): void
        {
            $text = $this->makeText(['stylePath' => 'Assets/UI/Heading.text-style.json', 'minimumScreenSize' => 14.0]);

            self::assertSame('Assets/UI/Heading.text-style.json', $text->stylePath);
            self::assertSame(14.0, $text->minimumScreenSize);
        }

        public function testVerticalAlignmentDefaultsToTop(): void
        {
            self::assertSame(TextVerticalAlignment::Top, $this->makeText()->verticalAlignment);
        }

        public function testVerticalAlignmentReadsTheResolvedEngineValue(): void
        {
            self::assertSame(
                TextVerticalAlignment::Middle,
                $this->makeText(['verticalAlignment' => 'middle'])->verticalAlignment,
            );
            self::assertSame(
                TextVerticalAlignment::Bottom,
                $this->makeText(['verticalAlignment' => 'bottom'])->verticalAlignment,
            );
            self::assertSame(
                TextVerticalAlignment::Top,
                $this->makeText(['verticalAlignment' => 'center'])->verticalAlignment,
            );
        }

        public function testAssigningVerticalAlignmentUsesTheEngine(): void
        {
            $text = $this->makeText();
            $text->verticalAlignment = TextVerticalAlignment::Middle;
            $text->verticalAlignment = TextVerticalAlignment::Bottom;
            $text->revertToStyle();

            self::assertSame(
                [
                    ['vertical_alignment', 12, 'middle'],
                    ['vertical_alignment', 12, 'bottom'],
                    ['revert_to_style', 12],
                ],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }

        public function testAssigningAStyleAndRevertingToItUseTheEngine(): void
        {
            $text = $this->makeText();

            $text->stylePath = 'Assets/UI/Heading.text-style.json';
            $text->minimumScreenSize = 12.0;
            $text->revertToStyle();
            $text->stylePath = '';

            self::assertSame(
                [
                    ['style_path', 12, 'Assets/UI/Heading.text-style.json'],
                    ['minimum_screen_size', 12, 12.0],
                    ['revert_to_style', 12],
                    ['style_path', 12, ''],
                ],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }
    }
}
