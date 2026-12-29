<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

/** Overrides how a Layout Group sizes one child, or lets the child keep its own Rect Transform. */
final readonly class UILayoutElement
{
    public function __construct(
        public UILayoutAxis $width = new UILayoutAxis(),
        public UILayoutAxis $height = new UILayoutAxis(),
        public bool $ignoreLayout = false,
    ) {}

    /** @internal */
    public static function fromState(array $state): self
    {
        return new self(
            UILayoutAxis::fromState($state['width'] ?? []),
            UILayoutAxis::fromState($state['height'] ?? []),
            (bool) ($state['ignoreLayout'] ?? false),
        );
    }

    /** @internal */
    public function toState(): array
    {
        return [
            'width' => $this->width->toState(),
            'height' => $this->height->toState(),
            'ignoreLayout' => $this->ignoreLayout,
        ];
    }
}
