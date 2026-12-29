<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

/**
 * Places visible, enabled children in hierarchy order within their parent's bounds.
 *
 * Assign to {@see UIElement::$layoutGroup}. Spacing and padding are in canvas
 * units. Disabling size control on an axis keeps child sizes on that axis.
 * Switching to {@see UILayoutMode::None} restores authored placement.
 * A Grid uses uniform cells. It fits columns automatically unless you set
 * a fixed constraint. Cell dimensions are independent of child sizing hints.
 */
final readonly class UILayoutGroup
{
    public function __construct(
        public UILayoutMode $mode = UILayoutMode::None,
        public UILayoutPadding $padding = new UILayoutPadding(),
        public float $horizontalSpacing = 0.0,
        public float $verticalSpacing = 0.0,
        public UILayoutAlignment $horizontalAlignment = UILayoutAlignment::Start,
        public UILayoutAlignment $verticalAlignment = UILayoutAlignment::Start,
        public bool $controlWidth = true,
        public bool $controlHeight = true,
        public float $cellWidth = 100.0,
        public float $cellHeight = 30.0,
        public UILayoutGridConstraint $gridConstraint = UILayoutGridConstraint::Auto,
        public int $constraintCount = 1,
    ) {}

    /** @internal */
    public static function fromState(array $state): self
    {
        return new self(
            UILayoutMode::tryFrom((string) ($state['mode'] ?? '')) ?? UILayoutMode::None,
            UILayoutPadding::fromState($state['padding'] ?? []),
            (float) ($state['spacing']['x'] ?? 0.0),
            (float) ($state['spacing']['y'] ?? 0.0),
            UILayoutAlignment::tryFrom((string) ($state['horizontalAlignment'] ?? '')) ?? UILayoutAlignment::Start,
            UILayoutAlignment::tryFrom((string) ($state['verticalAlignment'] ?? '')) ?? UILayoutAlignment::Start,
            (bool) ($state['controlWidth'] ?? true),
            (bool) ($state['controlHeight'] ?? true),
            (float) ($state['cellSize']['x'] ?? 100.0),
            (float) ($state['cellSize']['y'] ?? 30.0),
            UILayoutGridConstraint::tryFrom((string) ($state['gridConstraint'] ?? '')) ?? UILayoutGridConstraint::Auto,
            (int) ($state['constraintCount'] ?? 1),
        );
    }

    /** @internal */
    public function toState(): array
    {
        return [
            'mode' => $this->mode->value,
            'padding' => $this->padding,
            'spacing' => ['x' => $this->horizontalSpacing, 'y' => $this->verticalSpacing],
            'horizontalAlignment' => $this->horizontalAlignment->value,
            'verticalAlignment' => $this->verticalAlignment->value,
            'controlWidth' => $this->controlWidth,
            'controlHeight' => $this->controlHeight,
            'cellSize' => ['x' => $this->cellWidth, 'y' => $this->cellHeight],
            'gridConstraint' => $this->gridConstraint->value,
            'constraintCount' => $this->constraintCount,
        ];
    }
}
