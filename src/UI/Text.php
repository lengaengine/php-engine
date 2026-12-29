<?php

declare(strict_types=1);

namespace Lenga\Engine\UI;

use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\NativeEngine;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Enumerations\TextAlignment;
use Lenga\Engine\Enumerations\TextLetterCase;
use Lenga\Engine\Enumerations\TextOverflow;
use Lenga\Engine\Enumerations\TextVerticalAlignment;
use Lenga\Engine\Internal\ColorBridge;

/**
 * A UI element that shows a line or block of text, such as a label, score counter, instruction or menu title.
 *
 * It inherits layout, visibility and hierarchy from {@see UIElement}. Update it
 * from a Behaviour that holds a reference to it:
 *
 * ```php
 * $this->scoreLabel = Scene::getActive()?->findCanvas('HUD')?->findTextByName('Score Label');
 * if ($this->scoreLabel !== null) {
 *     $this->scoreLabel->text = 'Score: ' . $this->score;
 * }
 * ```
 *
 * For crisp scalable text and outlines, use an SDF font: generate a
 * `.sdf-font.json` asset from a `.ttf` or `.otf` font in the editor, assign it
 * to {@see Text::$fontPath} and set {@see Text::$useSdf}.
 *
 * To give many labels one look, assign a Text Style asset (`.text-style.json`)
 * to {@see Text::$stylePath}. Each look property, such as {@see Text::$fontSize}
 * or {@see Text::$color}, reads the value the text is drawn with: its own
 * value when it sets one, its style's otherwise, then the project's Default
 * Text Style from Project Settings. Assigning a look property makes that value
 * the text's own; {@see Text::revertToStyle()} gives every value back to the
 * style:
 *
 * ```php
 * $this->title->stylePath = 'Assets/UI/Heading.text-style.json';
 * $this->title->color = Color::red(); // The title keeps its style's other values.
 * $this->title->revertToStyle();      // The colour comes from the style again.
 * ```
 *
 * To fit text of unknown length, such as a player's name, set
 * {@see Text::$overflow} to end a long line with "…", and read
 * {@see Text::$renderedWidth} to place something right after it:
 *
 * ```php
 * $this->nameLabel->overflow = TextOverflow::Ellipsis;
 * $this->nameLabel->text = $playerName;
 * $tagX = $this->nameLabel->renderedWidth + 8.0;
 * ```
 */
final class Text extends UIElement
{
    /**
     * The element type's name, as the engine reports it.
     */
    protected const string NATIVE_TYPE = 'Text';

    /** The string the element displays. Defaults to an empty string. */
    public string $text {
        get {
            return (string) ($this->getState()['text'] ?? '');
        }

        set(string $value) {
            NativeEngine::call('ui_text_set_text', $this->getId(), $value);
        }
    }

    /**
     * Whether icon tags in the text draw icons, such as the tag
     * {@see \Lenga\Engine\Core\Input::getBindingIcon()} returns for a control.
     * To use a project texture, write <sprite="asset://ID"> with its asset ID.
     *
     * Off, the text is drawn exactly as written, so a name a player typed or
     * a server sent never turns into an icon. Defaults to `false`.
     */
    public bool $richText {
        get {
            return (bool) ($this->getState()['richText'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('ui_text_set_rich_text', $this->getId(), $value);
        }
    }

    /**
     * Project-relative path to the Text Style asset the text takes its look
     * from, such as `Assets/UI/Heading.text-style.json`.
     *
     * Assigning a style replaces the values the text set itself: every look
     * property then reads the style's value. An empty string uses the project's
     * Default Text Style, or the built-in look when the project has none.
     * Defaults to an empty string.
     */
    public string $stylePath {
        get {
            return (string) ($this->getState()['stylePath'] ?? '');
        }

        set(string $value) {
            NativeEngine::call('ui_text_set_style_path', $this->getId(), $value);
        }
    }

    /**
     * The smallest size, in screen pixels, the text is drawn and measured at
     * when the canvas scales it down for a smaller window.
     *
     * The text is drawn at the larger of {@see Text::$fontSize} scaled by the
     * canvas and this size, so small labels stay readable in a small window.
     * `0.0` lets the text scale freely. Negative values are stored as `0.0`.
     * Defaults to `0.0`.
     */
    public float $minimumScreenSize {
        get {
            return (float) ($this->getState()['minimumScreenSize'] ?? 0.0);
        }

        set(float $value) {
            NativeEngine::call('ui_text_set_minimum_screen_size', $this->getId(), $value);
        }
    }

    /**
     * Gives every look value the text set itself back to its style.
     *
     * Afterwards each look property reads the value of {@see Text::$stylePath},
     * the styles it is based on, or the project's Default Text Style.
     */
    public function revertToStyle(): void
    {
        NativeEngine::call('ui_text_revert_to_style', $this->getId());
    }

    /**
     * Where each line is placed across the rect.
     *
     * Defaults to `TextAlignment::Left`.
     */
    public TextAlignment $alignment {
        get {
            return TextAlignment::tryFrom((string) ($this->getState()['alignment'] ?? '')) ?? TextAlignment::Left;
        }

        set(TextAlignment $value) {
            NativeEngine::call('ui_text_set_alignment', $this->getId(), $value->value);
        }
    }

    /**
     * Where the block of lines sits up and down the rect: at the top, in the
     * middle or at the bottom.
     *
     * Use {@see TextVerticalAlignment::Middle} to centre a label in a panel
     * or bar whatever its font size or number of lines. The block is never
     * cut to the rect: a taller block runs down past the bottom with `Top`,
     * past both edges with `Middle` and up past the top with `Bottom`.
     * A look property: its Text Style can set it.
     *
     * Defaults to `TextVerticalAlignment::Top`.
     */
    public TextVerticalAlignment $verticalAlignment {
        get {
            return TextVerticalAlignment::tryFrom((string) ($this->getState()['verticalAlignment'] ?? ''))
                ?? TextVerticalAlignment::Top;
        }

        set(TextVerticalAlignment $value) {
            NativeEngine::call('ui_text_set_vertical_alignment', $this->getId(), $value->value);
        }
    }

    /**
     * Whether the text is drawn bold.
     *
     * Defaults to `false`.
     */
    public bool $bold {
        get {
            return (bool) ($this->getState()['bold'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('ui_text_set_bold', $this->getId(), $value);
        }
    }

    /**
     * Whether the text is drawn slanted.
     *
     * Defaults to `false`.
     */
    public bool $italic {
        get {
            return (bool) ($this->getState()['italic'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('ui_text_set_italic', $this->getId(), $value);
        }
    }

    /**
     * Whether each line is underlined.
     *
     * Defaults to `false`.
     */
    public bool $underline {
        get {
            return (bool) ($this->getState()['underline'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('ui_text_set_underline', $this->getId(), $value);
        }
    }

    /**
     * How the case of the letters is shown. {@see Text::$text} keeps the text
     * as written.
     *
     * Defaults to `TextLetterCase::AsWritten`.
     */
    public TextLetterCase $letterCase {
        get {
            return TextLetterCase::tryFrom((string) ($this->getState()['letterCase'] ?? '')) ?? TextLetterCase::AsWritten;
        }

        set(TextLetterCase $value) {
            NativeEngine::call('ui_text_set_letter_case', $this->getId(), $value->value);
        }
    }

    /**
     * What the text does with a line wider than its rect.
     *
     * {@see TextOverflow::Overflow} draws the line in full, past the rect's
     * right edge. {@see TextOverflow::Ellipsis} cuts it at the last whole
     * character that fits and draws "…" after it, or "..." when the font has
     * no "…" character. {@see TextOverflow::Truncate} cuts it with no mark.
     * Each line is cut on its own. A cut line set to justify is drawn
     * left-aligned.
     *
     * Defaults to `TextOverflow::Overflow`.
     */
    public TextOverflow $overflow {
        get {
            return TextOverflow::tryFrom((string) ($this->getState()['overflow'] ?? '')) ?? TextOverflow::Overflow;
        }

        set(TextOverflow $value) {
            NativeEngine::call('ui_text_set_overflow', $this->getId(), $value->value);
        }
    }

    /**
     * The width of the widest line of the text in full, in canvas pixels,
     * ignoring the rect and {@see Text::$overflow}.
     *
     * Measured with the element's font, size and style as it is drawn on the
     * current screen. Glyphs are drawn at whole-pixel sizes, so the width can
     * differ by about a pixel between screen sizes. Read-only.
     */
    public float $preferredWidth {
        get => (float) ($this->getState()['preferredWidth'] ?? 0.0);
    }

    /**
     * The height of all the lines of the text, in canvas pixels. Read-only.
     */
    public float $preferredHeight {
        get => (float) ($this->getState()['preferredHeight'] ?? 0.0);
    }

    /**
     * The width of the widest line as it is drawn, in canvas pixels: after an
     * Ellipsis or Truncate cut, at most the rect's width.
     *
     * Use it to place something right after the text. Read-only.
     */
    public float $renderedWidth {
        get => (float) ($this->getState()['renderedWidth'] ?? 0.0);
    }

    /**
     * Font size in canvas pixels. The canvas scales it with the screen.
     *
     * Defaults to `24.0`.
     */
    public float $fontSize {
        get {
            return (float) ($this->getState()['fontSize'] ?? 24.0);
        }

        set(float $value) {
            NativeEngine::call('ui_text_set_font_size', $this->getId(), $value);
        }
    }

    /**
     * Project-relative path to the font asset, such as `Assets/Fonts/HUD.ttf` or `Assets/Fonts/HUD.sdf-font.json`.
     *
     * An empty string uses Lenga's default UI font.
     */
    public string $fontPath {
        get {
            return (string) ($this->getState()['fontPath'] ?? '');
        }

        set(string $value) {
            NativeEngine::call('ui_text_set_font_path', $this->getId(), $value);
        }
    }

    /**
     * Extra space between the letters of the text, as a fraction of the font size (em).
     *
     * `0.04` adds 4% of the font size after each letter but the last of a line. Negative values draw letters closer.
     * Defaults to `0.0`.
     */
    public float $letterSpacing {
        get {
            return (float) ($this->getState()['letterSpacing'] ?? 0.0);
        }

        set(float $value) {
            NativeEngine::call('ui_text_set_letter_spacing', $this->getId(), $value);
        }
    }

    /**
     * Give each glyph the same advance as a fraction of the font size (em).
     *
     * For example, `0.65` advances by 65% of the font size per glyph, before
     * letter spacing. The font, baseline and line height stay the same.
     * The default `0.0` uses the font's natural advances.
     */
    public float $fixedGlyphAdvance {
        get {
            return (float) ($this->getState()['fixedGlyphAdvance'] ?? 0.0);
        }

        set(float $value) {
            NativeEngine::call('ui_text_set_fixed_glyph_advance', $this->getId(), $value);
        }
    }

    /**
     * Whether the text renders with SDF, which stays crisp at any size.
     *
     * Use it with a `.sdf-font.json` font in {@see Text::$fontPath}. Defaults to `false`.
     */
    public bool $useSdf {
        get {
            return (bool) ($this->getState()['useSdf'] ?? false);
        }

        set(bool $value) {
            NativeEngine::call('ui_text_set_use_sdf', $this->getId(), $value);
        }
    }

    /**
     * Width of the outline around SDF text, in pixels. 0 draws no outline.
     *
     * Applies when {@see Text::$useSdf} is true. Defaults to `0.0`.
     */
    public float $sdfOutlineWidth {
        get {
            return (float) ($this->getState()['sdfOutlineWidth'] ?? 0.0);
        }

        set(float $value) {
            NativeEngine::call('ui_text_set_sdf_outline_width', $this->getId(), $value);
        }
    }

    /**
     * Edge softness of SDF text and its outline, in pixels. Higher values give softer edges.
     *
     * Applies when {@see Text::$useSdf} is true. Defaults to `0.5`.
     */
    public float $sdfSoftness {
        get {
            return (float) ($this->getState()['sdfSoftness'] ?? 0.5);
        }

        set(float $value) {
            NativeEngine::call('ui_text_set_sdf_softness', $this->getId(), $value);
        }
    }

    /**
     * The text fill color.
     *
     * Defaults to white.
     */
    public Color $color {
        get => ColorBridge::fromState($this->getState()['color'] ?? null, Color::white());

        set(Color $value) {
            $color = $value->toRGBA();
            NativeEngine::call('ui_text_set_color', $this->getId(), $color['r'], $color['g'], $color['b'], $color['a']);
        }
    }

    /**
     * Gets the text fill color as byte-channel RGBA values.
     *
     * @return array{r: int, g: int, b: int, a: int}
     */
    public function getColor(): array
    {
        return $this->color->toRGBA();
    }

    /**
     * Sets the text fill color.
     *
     * Same as assigning {@see Text::$color}, with byte channels or an array also accepted.
     *
     * @param Color|array{r?: int|float, g?: int|float, b?: int|float, a?: int|float, 0?: int|float, 1?: int|float, 2?: int|float, 3?: int|float}|int $red A {@see Color}, an array of 0 to 255 channels, or the red channel from 0 to 255 when you pass the channels separately.
     * @param int|null $green The green channel from 0 to 255. Required when `$red` is an int.
     * @param int|null $blue The blue channel from 0 to 255. Required when `$red` is an int.
     * @param int $alpha The alpha channel from 0 (transparent) to 255 (opaque). Used only when `$red` is an int.
     * @throws \InvalidArgumentException When `$red` is an int and `$green` or `$blue` is missing.
     */
    public function setColor(Color|array|int $red, ?int $green = null, ?int $blue = null, int $alpha = 255): void
    {
        $color = ColorBridge::toNative($red, $green, $blue, $alpha);
        NativeEngine::call('ui_text_set_color', $this->getId(), $color['r'], $color['g'], $color['b'], $color['a']);
    }

    /**
     * Measures `$text` with this element's font, size and style, without
     * changing the element.
     *
     * Use it to size a rect before setting its text, such as the space a tag
     * needs after a name.
     *
     * @param string $text The text to measure. Each line break starts a new line.
     * @return Vector2 The width of its widest line and the height of all its lines, in canvas pixels.
     */
    public function measure(string $text): Vector2
    {
        $size = NativeEngine::call('ui_text_measure', $this->getId(), $text);
        if (!is_array($size)) {
            return new Vector2();
        }

        return new Vector2((float) ($size['x'] ?? 0.0), (float) ($size['y'] ?? 0.0));
    }

    /**
     * Gets the text outline color as a Color value.
     *
     * The outline applies to text drawn with a normal `.ttf` or `.otf` font.
     * Returns black when no outline color is set.
     */
    public function getOutlineTint(): Color
    {
        return ColorBridge::fromState($this->getState()['outlineColor'] ?? null, Color::black());
    }

    /**
     * Gets the text outline color as byte-channel RGBA values.
     *
     * @return array{r: int, g: int, b: int, a: int}
     */
    public function getOutlineColor(): array
    {
        return $this->getOutlineTint()->toRGBA();
    }

    /**
     * Gets how far the outline of normal `.ttf` or `.otf` text is drawn from the text, in canvas pixels.
     *
     * For SDF text, use {@see Text::$sdfOutlineWidth}.
     *
     * @return array{x:float, y:float} The horizontal and vertical offsets. Each defaults to `1.0`.
     */
    public function getOutlineDistance(): array
    {
        /** @var array{x?: float, y?: float} $value */
        $value = $this->getState()['outlineDistance'] ?? [];

        return [
            'x' => (float) ($value['x'] ?? 1.0),
            'y' => (float) ($value['y'] ?? 1.0),
        ];
    }
}
