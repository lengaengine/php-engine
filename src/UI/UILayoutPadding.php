<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

/** Space reserved inside the four edges of a Layout Group, in canvas units. */
final readonly class UILayoutPadding
{
    public function __construct(
        public float $left = 0.0,
        public float $right = 0.0,
        public float $top = 0.0,
        public float $bottom = 0.0,
    ) {}

    /** @internal */
    public static function fromState(array $state): self
    {
        return new self(
            (float) ($state['left'] ?? 0.0),
            (float) ($state['right'] ?? 0.0),
            (float) ($state['top'] ?? 0.0),
            (float) ($state['bottom'] ?? 0.0),
        );
    }
}
