<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

/** Sizing hints for one axis on a child of a Layout Group. */
final readonly class UILayoutAxis
{
    /**
     * @param float|null $minimum Smallest permitted size in canvas units. Null lets it shrink to zero.
     * @param float|null $preferred Size to request before distributing extra space. Null uses the authored size.
     * @param float $flexible Relative share of surplus space when this is the group's main axis.
     */
    public function __construct(
        public ?float $minimum = null,
        public ?float $preferred = null,
        public float $flexible = 0.0,
    ) {}

    /** @internal */
    public static function fromState(array $state): self
    {
        $minimum = (float) ($state['minimum'] ?? -1.0);
        $preferred = (float) ($state['preferred'] ?? -1.0);

        return new self(
            $minimum >= 0.0 ? $minimum : null,
            $preferred >= 0.0 ? $preferred : null,
            (float) ($state['flexible'] ?? 0.0),
        );
    }

    /** @internal */
    public function toState(): array
    {
        return [
            'minimum' => $this->minimum ?? -1.0,
            'preferred' => $this->preferred ?? -1.0,
            'flexible' => $this->flexible,
        ];
    }
}
