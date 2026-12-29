<?php

declare(strict_types=1);

namespace Lenga\Engine\Tests\Core;

use Lenga\Engine\Core\Input;
use Lenga\Engine\Enumerations\InputDeviceFamily;
use Lenga\Engine\Enumerations\KeyCode;
use Lenga\Engine\Enumerations\TouchPhase;
use Lenga\Engine\Exceptions\LengaRuntimeUnavailableException;
use PHPUnit\Framework\TestCase;

final class InputTest extends TestCase
{
    protected function tearDown(): void
    {
        Input::syncTouchSnapshotFromNative([], false, false);
    }

    public function testNativeTouchSnapshotSyncsStaticProperties(): void
    {
        Input::syncTouchSnapshotFromNative([
            [
                'fingerId' => 4,
                'position' => ['x' => 12.5, 'y' => 24.0],
                'rawPosition' => ['x' => 12.5, 'y' => 24.0],
                'deltaPosition' => ['x' => 2.5, 'y' => -1.0],
                'deltaTime' => 0.016,
                'phase' => 'Moved',
                'pressure' => 1.0,
                'maximumPossiblePressure' => 1.0,
                'tapCount' => 1,
            ],
        ], true, false);

        self::assertSame(1, Input::$touchCount);
        self::assertTrue(Input::$touchSupported);
        self::assertFalse(Input::$touchPressureSupported);
        self::assertSame(4, Input::$touches[0]->fingerId);
        self::assertSame(12.5, Input::$touches[0]->position->x);
        self::assertSame(24.0, Input::$touches[0]->position->y);
        self::assertSame(TouchPhase::MOVED, Input::$touches[0]->phase);
    }

    public function testDeviceChangesReportTheCurrentLayoutAndSlotOnlyOnTransitions(): void
    {
        $changes = [];
        $subscription = Input::getDeviceChanged()->add(
            static function (InputDeviceFamily $family, ?int $slot) use (&$changes): void {
                self::assertSame($family, Input::getLastUsedDeviceFamily());
                self::assertSame($slot, Input::getLastUsedGamepad());
                $changes[] = [$family, $slot];
            },
        );
        try {
            foreach ([['Xbox', 0], ['Xbox', 0], ['Xbox', 1], ['PlayStation', 1], ['Switch', 1],
                ['Gamepad', 1], ['Touch', -1], ['KeyboardMouse', -1]] as [$family, $slot]) {
                Input::syncTouchSnapshotFromNative([], true, false, $family, $slot);
            }
        } finally {
            $subscription->dispose();
        }
        Input::syncTouchSnapshotFromNative([], true, false, 'Touch');
        self::assertSame([
            [InputDeviceFamily::XBOX, 0],
            [InputDeviceFamily::XBOX, 1],
            [InputDeviceFamily::PLAYSTATION, 1],
            [InputDeviceFamily::SWITCH, 1],
            [InputDeviceFamily::GAMEPAD, 1],
            [InputDeviceFamily::TOUCH, null],
            [InputDeviceFamily::KEYBOARD_MOUSE, null],
        ], $changes);
    }

    public function testMouseButtonApiRequiresNativeRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);

        Input::getMouseButton(0);
    }

    public function testGetTouchRequiresNativeRuntime(): void
    {
        $this->expectException(LengaRuntimeUnavailableException::class);

        Input::getTouch(0);
    }

    public function testKeyCodesResolveAsciiLettersAndDigits(): void
    {
        self::assertSame(65, KeyCode::resolve(KeyCode::A));
        self::assertSame(90, KeyCode::resolve(' key_z '));
        self::assertSame(48, KeyCode::resolve(KeyCode::ZERO));
        self::assertSame(57, KeyCode::resolve('KEY_9'));
        self::assertSame(301, KeyCode::resolve(KeyCode::F12));
        self::assertSame(265, KeyCode::resolve('UpArrow'));
        self::assertNull(KeyCode::resolve('@'));
        self::assertNull(KeyCode::resolve("\xE9"));
    }
}
