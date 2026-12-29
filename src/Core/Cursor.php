<?php

declare(strict_types=1);

namespace Lenga\Engine\Core;

use Lenga\Engine\Enumerations\CursorLockMode;

/**
 * Controls mouse capture for the running game.
 *
 * Request CursorLockMode::LOCKED when the player starts aiming. While the
 * mouse is held, use {@see Input::getMousePositionDelta()} to turn the camera.
 * Request CursorLockMode::NONE before showing a menu.
 */
final class Cursor
{
    private function __construct() {}

    /**
     * Returns the mode the game requested, even while the window is unfocused.
     *
     * @return CursorLockMode The requested mode, initially CursorLockMode::NONE.
     */
    public static function getLockMode(): CursorLockMode
    {
        return CursorLockMode::from(NativeEngine::call('cursor_get_lock_mode'));
    }

    /**
     * Requests capture or releases the mouse immediately. A browser may wait
     * for a click inside the game. After focus loss or browser Escape, the
     * click that restores capture is reserved for that purpose.
     *
     * @param CursorLockMode $mode The mode to use until the game changes it.
     */
    public static function setLockMode(CursorLockMode $mode): void
    {
        NativeEngine::call('cursor_set_lock_mode', $mode->value);
    }

    /**
     * Returns whether the game currently holds the mouse. On devices without
     * capture this stays false. To pause on loss, look for a change from true
     * to false so players on those devices can still start the game.
     *
     * @return bool True only while the platform grants capture.
     */
    public static function isLocked(): bool
    {
        return NativeEngine::call('cursor_is_locked');
    }
}
