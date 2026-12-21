<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

use Lenga\Engine\Core\Vector2;

/** Immutable mapping between a canvas and its game viewport at one instant. */
final readonly class VisibleCanvasRect
{
    /** @internal Read Canvas::$visibleRect to obtain a snapshot. */
    public function __construct(
        /** Left edge in canvas units. */
        public float $x,
        /** Top edge in canvas units. */
        public float $y,
        /** Visible width in canvas units. */
        public float $width,
        /** Visible height in canvas units. */
        public float $height,
        /** Left edge in screen coordinates. */
        public float $screenX,
        /** Top edge in screen coordinates. */
        public float $screenY,
        /** Screen units per canvas unit. */
        public float $scale,
    ) {
    }

    /** Convert a screen point to a new canvas point, without clamping it to the viewport. */
    public function screenToCanvas(Vector2 $point): Vector2
    {
        return new Vector2(
            $this->x + ($point->x - $this->screenX) / $this->scale,
            $this->y + ($point->y - $this->screenY) / $this->scale,
        );
    }

    /** Convert a canvas point to a new screen point, including the viewport offset. */
    public function canvasToScreen(Vector2 $point): Vector2
    {
        return new Vector2(
            $this->screenX + ($point->x - $this->x) * $this->scale,
            $this->screenY + ($point->y - $this->y) * $this->scale,
        );
    }
}
