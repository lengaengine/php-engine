<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

use Lenga\Engine\Core\NativeEngine;

/**
 * Fades, locks or lets clicks through a UI element and everything under it at once.
 *
 * Every {@see UIElement} has one in {@see UIElement::$group}, shown as UI Group
 * in the Inspector. Use it on a panel to fade a whole menu in or out, to stop
 * a menu's buttons taking input while it animates, or to let clicks pass
 * through a decorative overlay.
 *
 * The settings apply to the element and all of its children:
 *
 * - Alphas multiply, so a panel at `0.5` holding a button at `0.5` draws the button at `0.25`.
 * - Interactable off anywhere above a Button, Toggle, Slider or Input Field stops it taking input
 *   and draws it in its disabled colours. Its own {@see Button::$interactable} setting is kept.
 * - Blocks Raycasts off anywhere above an element lets the pointer pass through it to what is behind.
 *   The keyboard and gamepad still reach it.
 *
 * ```php
 * // Fade the pause menu out, and stop its buttons taking clicks while it fades.
 * $this->pauseMenu->group->interactable = false;
 * Tween::uiGroupAlphaTo($this->pauseMenu, 0.0, 0.25);
 * ```
 *
 * To change the alpha smoothly, use {@see \Lenga\Engine\Tweening\Tween::uiGroupAlphaTo()}.
 */
final class UIGroup
{
    /**
     * @internal
     * @param int $elementId The engine ID of the element this group belongs to.
     */
    public function __construct(private readonly int $elementId)
    {
    }

    /**
     * How opaque the element and everything under it are drawn, from `0` (invisible) to `1`.
     *
     * An element at `0` is still there: it can take clicks unless
     * {@see UIGroup::$blocksRaycasts} is off. Values outside 0 to 1 are
     * treated as the nearest end. Defaults to `1`.
     */
    public float $alpha {
        get {
            return (float) ($this->getState()['alpha'] ?? 1.0);
        }

        set(float $value) {
            $state = $this->getState();
            $this->write($value, (bool) ($state['interactable'] ?? true), (bool) ($state['blocksRaycasts'] ?? true));
        }
    }

    /**
     * Whether Buttons, Toggles, Sliders and Input Fields in the group take input.
     *
     * Off draws them in their disabled colours. Defaults to `true`.
     */
    public bool $interactable {
        get {
            return (bool) ($this->getState()['interactable'] ?? true);
        }

        set(bool $value) {
            $state = $this->getState();
            $this->write((float) ($state['alpha'] ?? 1.0), $value, (bool) ($state['blocksRaycasts'] ?? true));
        }
    }

    /**
     * Whether the pointer can reach the group's elements.
     *
     * Off lets clicks and taps pass through to whatever is behind. The
     * keyboard and gamepad still reach them. Defaults to `true`.
     */
    public bool $blocksRaycasts {
        get {
            return (bool) ($this->getState()['blocksRaycasts'] ?? true);
        }

        set(bool $value) {
            $state = $this->getState();
            $this->write((float) ($state['alpha'] ?? 1.0), (bool) ($state['interactable'] ?? true), $value);
        }
    }

    /**
     * Returns the runtime ID of the UI element this group belongs to.
     *
     * It matches {@see UIElement::getId()} for that element.
     */
    public function getElementId(): int
    {
        return $this->elementId;
    }

    private function write(float $alpha, bool $interactable, bool $blocksRaycasts): void
    {
        NativeEngine::call('ui_element_set_group', $this->elementId, $alpha, $interactable, $blocksRaycasts);
    }

    /**
     * @return array{alpha?: float, interactable?: bool, blocksRaycasts?: bool}
     */
    private function getState(): array
    {
        $state = NativeEngine::call('ui_element_get_state', $this->elementId);
        $group = \is_array($state) ? ($state['group'] ?? []) : [];

        return \is_array($group) ? $group : [];
    }
}
