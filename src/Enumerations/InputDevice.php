<?php

namespace Lenga\Engine\Enumerations;

/**
 * The kind of device a player plays with.
 *
 * {@see \Lenga\Engine\Core\Input::getLastUsedDevice()} says which one the
 * player used most recently, so prompts can name the controls they hold:
 *
 * ```php
 * $key = Input::getBindingDisplayName('Fire');
 * $this->prompt->text = 'PRESS ' . strtoupper($key);
 * ```
 */
enum InputDevice: int
{
    /** The keyboard and the mouse. */
    case KEYBOARD_MOUSE = 0;

    /** A controller. */
    case GAMEPAD = 1;

    /** A touch screen. */
    case TOUCH = 2;
}
