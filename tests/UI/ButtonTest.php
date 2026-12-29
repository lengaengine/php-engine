<?php

declare(strict_types=1);

namespace {
    require_once __DIR__ . '/NativeUiTestDoubles.php';

    lenga_ui_test_declare_setters('button', [
        'disabled_text_color', 'disabled_outline_color', 'show_focus_ring', 'letter_spacing',
        'label_alignment', 'label_padding_left', 'label_padding_right', 'navigation_wrap',
    ]);
}

namespace Lenga\Engine\Tests\UI {
    use Lenga\Engine\Core\Color;
    use Lenga\Engine\Enumerations\ButtonLabelAlignment;
    use Lenga\Engine\Enumerations\ButtonNavigationWrap;
    use Lenga\Engine\UI\Button;
    use Lenga\Engine\UI\UIElement;
    use PHPUnit\Framework\TestCase;

    final class ButtonTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_ui_test_state'] = ['nextId' => 40, 'elements' => [], 'calls' => [], 'created' => []];
            UIElement::releaseNativeElements([9]);
        }

        private function makeButton(array $state = []): Button
        {
            $GLOBALS['lenga_ui_test_state']['elements'][9] = ['id' => 9, 'type' => 'Button', 'name' => 'Play'] + $state;

            $button = UIElement::fromNativeLookupData(['id' => 9, 'type' => 'Button', 'name' => 'Play', 'canvasId' => 3]);
            self::assertInstanceOf(Button::class, $button);

            return $button;
        }

        public function testDisabledContentColorsDefaultToTheDimmedGrey(): void
        {
            $button = $this->makeButton();

            self::assertSame(['r' => 118, 'g' => 118, 'b' => 118, 'a' => 255], $button->disabledTextColor->toRGBA());
            self::assertSame(['r' => 118, 'g' => 118, 'b' => 118, 'a' => 255], $button->disabledOutlineColor->toRGBA());
        }

        public function testDisabledContentColorsReadTheEngineState(): void
        {
            $button = $this->makeButton([
                'disabledTextColor' => ['r' => 10, 'g' => 20, 'b' => 30, 'a' => 40],
                'disabledOutlineColor' => ['r' => 50, 'g' => 60, 'b' => 70, 'a' => 80],
            ]);

            self::assertSame(['r' => 10, 'g' => 20, 'b' => 30, 'a' => 40], $button->disabledTextColor->toRGBA());
            self::assertSame(['r' => 50, 'g' => 60, 'b' => 70, 'a' => 80], $button->disabledOutlineColor->toRGBA());
        }

        public function testAssigningDisabledContentColorsSendsThemToTheEngine(): void
        {
            $button = $this->makeButton();

            $button->disabledTextColor = Color::fromRGBA(1, 2, 3, 4);
            $button->disabledOutlineColor = Color::fromRGBA(5, 6, 7, 8);

            self::assertSame(
                [
                    ['disabled_text_color', 9, 1, 2, 3, 4],
                    ['disabled_outline_color', 9, 5, 6, 7, 8],
                ],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }

        public function testFocusRingIsShownByDefault(): void
        {
            self::assertTrue($this->makeButton()->showFocusRing);
            self::assertFalse($this->makeButton(['showFocusRing' => false])->showFocusRing);
        }

        public function testTurningTheFocusRingOffSendsItToTheEngine(): void
        {
            $this->makeButton()->showFocusRing = false;

            self::assertSame([['show_focus_ring', 9, false]], $GLOBALS['lenga_ui_test_state']['calls']);
        }

        public function testLetterSpacingDefaultsToZero(): void
        {
            self::assertSame(0.0, $this->makeButton()->letterSpacing);
            self::assertSame(0.04, $this->makeButton(['letterSpacing' => 0.04])->letterSpacing);
        }

        public function testSettingLetterSpacingSendsItToTheEngine(): void
        {
            $this->makeButton()->letterSpacing = 0.04;

            self::assertSame([['letter_spacing', 9, 0.04]], $GLOBALS['lenga_ui_test_state']['calls']);
        }

        public function testLabelGeometryUsesButtonDefaultsAndReadsTheEngineState(): void
        {
            $button = $this->makeButton();
            self::assertSame(ButtonLabelAlignment::Center, $button->labelAlignment);
            self::assertSame(0.0, $button->labelPaddingLeft);
            self::assertSame(0.0, $button->labelPaddingRight);

            $button = $this->makeButton(['labelAlignment' => 'right', 'labelPaddingLeft' => 18.0, 'labelPaddingRight' => 7.5]);
            self::assertSame(ButtonLabelAlignment::Right, $button->labelAlignment);
            self::assertSame(18.0, $button->labelPaddingLeft);
            self::assertSame(7.5, $button->labelPaddingRight);
        }

        public function testLabelEditsOnlySendTheirOwnFields(): void
        {
            $button = $this->makeButton();
            $button->labelAlignment = ButtonLabelAlignment::Left;
            $button->labelPaddingLeft = 20.0;
            $button->labelPaddingRight = 5.0;

            self::assertSame(
                [['label_alignment', 9, 'left'], ['label_padding_left', 9, 20.0], ['label_padding_right', 9, 5.0]],
                $GLOBALS['lenga_ui_test_state']['calls'],
            );
        }

        public function testNavigationWrapInheritsTheCanvasByDefault(): void
        {
            self::assertSame(ButtonNavigationWrap::Inherit, $this->makeButton()->navigationWrap);
            self::assertSame(ButtonNavigationWrap::Stop, $this->makeButton(['navigationWrap' => 'Stop'])->navigationWrap);
            self::assertSame(ButtonNavigationWrap::Inherit, $this->makeButton(['navigationWrap' => 'Loop'])->navigationWrap);
        }

        public function testSettingNavigationWrapSendsItToTheEngine(): void
        {
            $button = $this->makeButton();

            $button->navigationWrap = ButtonNavigationWrap::Wrap;

            self::assertSame([['navigation_wrap', 9, 'Wrap']], $GLOBALS['lenga_ui_test_state']['calls']);
        }
    }
}
