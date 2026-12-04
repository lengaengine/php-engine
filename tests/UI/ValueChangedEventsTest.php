<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\UI;

use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Internal\ScriptDescriptions;
use Lenga\Engine\UI\Slider;
use Lenga\Engine\UI\Toggle;
use Lenga\Engine\UI\UIElement;
use PHPUnit\Framework\TestCase;

class UiEventParent extends Behaviour
{
    public function inheritedText(string $value): void {}
}

final class UiEventReceiver extends UiEventParent
{
    public function click(): void {}
    public function number(float $value): void {}
    public function toggle(bool $value): void {}
    public function optional(?string $value = null): void {}
    public function union(float|bool $value): void {}
    public function anything($value): void {}
    public function tooMany(string $value, int $other): void {}
    public function byReference(string &$value): void {}
    public function wrongType(array $value): void {}
    public function update(): void {}
    public function onTriggerEnter3D($contact = null): void {}
    public function onAnimationEvent(string $name): void {}
    public static function staticHandler(string $value): void {}
    protected function hiddenHandler(string $value): void {}
}

final class ValueChangedEventsTest extends TestCase
{
    public function test_ui_method_metadata_describes_only_callable_signatures(): void
    {
        $result = json_decode(ScriptDescriptions::describeJson([UiEventReceiver::class]), true, flags: JSON_THROW_ON_ERROR);
        $methods = array_column($result[UiEventReceiver::class]['uiEventMethods'], 'accepts', 'name');
        self::assertSame([
            'anything' => ['string', 'float', 'bool'],
            'click' => ['none'],
            'inheritedText' => ['string'],
            'number' => ['float'],
            'optional' => ['none', 'string'],
            'toggle' => ['bool'],
            'union' => ['float', 'bool'],
        ], $methods);
    }

    public function test_native_value_signals_pass_the_captured_value_to_the_same_wrapper(): void
    {
        $slider = UIElement::fromNativeLookupData(['id' => 710, 'type' => 'Slider']);
        $toggle = UIElement::fromNativeLookupData(['id' => 711, 'type' => 'Toggle']);
        self::assertInstanceOf(Slider::class, $slider);
        self::assertInstanceOf(Toggle::class, $toggle);

        try {
            $events = [];
            $slider->valueChanged->add(static function (float $value) use (&$events): void { $events[] = $value; });
            $toggle->valueChanged->add(static function (bool $value) use (&$events): void { $events[] = $value; });
            UIElement::dispatchNativeEvent(710, 'valueChanged', 0.25);
            UIElement::dispatchNativeEvent(711, 'valueChanged', false);
            UIElement::dispatchNativeEvent(711, 'valueChanged', true);
            UIElement::dispatchNativeEvent(710, 'valueChanged', 'wrong type');
            UIElement::dispatchNativeEvent(711, 'unknown', true);
            self::assertSame([0.25, false, true], $events);
            self::assertSame($slider, UIElement::fromNativeLookupData(['id' => 710, 'type' => 'Slider']));
        } finally {
            UIElement::releaseNativeElements([710, 711]);
        }
    }
}
