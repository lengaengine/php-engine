<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

/**
 * A layout container that draws nothing and cannot receive focus.
 *
 * Position its children together by moving its RectTransform. Use
 * {@see Canvas::createEmpty()} to make one at the root of a canvas.
 */
final class EmptyElement extends UIElement
{
    protected const string NATIVE_TYPE = 'Empty';
}
