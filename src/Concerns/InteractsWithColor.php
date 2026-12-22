<?php

namespace TALLKit\Concerns;

trait InteractsWithColor
{
    protected array $colors = [
        'red', 'orange', 'amber', 'yellow', 'lime', 'green', 'emerald', 'teal',
        'cyan', 'sky', 'blue', 'indigo', 'violet', 'purple', 'fuchsia', 'pink', 'rose',
        'slate', 'gray', 'zinc', 'stone',
    ];

    /**
     * Palettes that are not a hue: `accent` follows the app's accent theme colors and `inverse` is dark in
     * light mode and light in dark mode. They are colors for isColor(), not for colors() (tk:avatar's `auto`).
     */
    protected array $themeColors = ['accent', 'inverse'];

    /**
     * Internal: whether a value names a palette (a built-in hue, `accent`, `inverse` or one added in tallkit.colors);
     * false for null. The list is read once per request, so a color added to the config mid-request isn't seen.
     */
    public function isColor(?string $color): bool
    {
        if ($color === null) {
            return false;
        }

        // Runs several times per component: the colors are read once per request.
        $colors = $this->state('colors');

        if (! count($colors)) {
            $colors->exchangeArray(array_fill_keys([...$this->colors(), ...$this->themeColors], true));
        }

        return isset($colors[$color]);
    }

    /**
     * Internal: the palette names, the built-in ones then those added in tallkit.colors, each once.
     */
    public function colors(): array
    {
        return array_values(array_unique([...$this->colors, ...(array) config('tallkit.colors', [])]));
    }

    private function colorClass(?string $color, string $classes): ?string
    {
        return $this->isColor($color) ? "tallkit-color-{$color} {$classes}" : null;
    }

    /**
     * Internal: the focus ring of a control in a color, on :focus-visible (and aria-expanded with $expanded). Like the
     * other color classes below, null for an unknown color, so the view keeps its neutral default.
     */
    public function controlFocusRing(?string $color, bool $expanded = false): ?string
    {
        $selector = $expanded ? '[&:is(:focus-visible,[aria-expanded=true])]:' : 'focus-visible:';

        return $this->colorClass($color, "{$selector}outline-(--tallkit-ring)! {$selector}ring-(--tallkit-ring-soft)!");
    }

    /**
     * Internal: controlFocusRing() for a wrapper that shows the ring when its [data-tallkit-control] child has focus
     * (an input with a prefix, an editor).
     */
    public function controlFocusRingNested(?string $color, bool $expanded = false): ?string
    {
        $selector = $expanded
            ? 'has-[[data-tallkit-control]:is(:focus-visible,[aria-expanded=true])]:'
            : 'has-[[data-tallkit-control]:focus-visible]:';

        return $this->colorClass($color, "{$selector}outline-(--tallkit-ring)! {$selector}ring-(--tallkit-ring-soft)!");
    }

    /**
     * Internal: a ring in the color's ring shade; null for an unknown color.
     */
    public function ring(?string $color): ?string
    {
        return $this->colorClass($color, 'ring-(--tallkit-ring)');
    }

    /**
     * Internal: the color's faint background (the upload dropzone while dragging); null for an unknown color.
     */
    public function faintBackground(?string $color): ?string
    {
        return $this->colorClass($color, 'bg-(--tallkit-faint)');
    }

    /**
     * Internal: a border in the color's ring shade; null for an unknown color.
     */
    public function ringBorder(?string $color): ?string
    {
        return $this->colorClass($color, 'border-(--tallkit-ring)');
    }

    /**
     * Internal: the fill of a checked checkbox, radio or switch; $wrapped when the classes go on a wrapper of the input
     * (has-[input:checked]) rather than the input itself. Null for an unknown color.
     */
    public function checkedBackground(?string $color, bool $wrapped = false): ?string
    {
        return $this->colorClass($color, ($wrapped ? 'has-[input:checked]:' : 'checked:').'bg-(--tallkit-fill)');
    }

    /**
     * Internal: the text color on a checked fill (a checkmark); null for an unknown color.
     */
    public function checkedForeground(?string $color): ?string
    {
        return $this->colorClass($color, 'text-(--tallkit-on-fill)');
    }

    /**
     * Internal: the dot on a checked fill (a radio's dot, a switch's thumb); null for an unknown color.
     */
    public function checkedDot(?string $color): ?string
    {
        return $this->colorClass($color, 'bg-(--tallkit-on-fill)');
    }

    /**
     * Internal: the color's fill with its text color; null for an unknown color.
     */
    public function background(?string $color): ?string
    {
        return $this->colorClass($color, 'bg-(--tallkit-fill) text-(--tallkit-on-fill)');
    }

    /**
     * Internal: a border in the color's fill shade; null for an unknown color.
     */
    public function border(?string $color): ?string
    {
        return $this->colorClass($color, 'border-(--tallkit-fill)');
    }

    /**
     * Internal: text in the color, with $prefix (a variant such as "hover:") before the class; null for an unknown
     * color.
     */
    public function text(?string $color, ?string $prefix = null): ?string
    {
        return $this->colorClass($color, "{$prefix}text-(--tallkit-text)");
    }

    /**
     * Internal: text in the color's solid (darker) shade; null for an unknown color.
     */
    public function textStrong(?string $color): ?string
    {
        return $this->colorClass($color, 'text-(--tallkit-solid)');
    }

    protected function frameBackground(?string $color): ?string
    {
        return $this->colorClass($color, 'tallkit-frame bg-(--tallkit-frame) text-(--tallkit-on-frame)');
    }

    /**
     * Internal: the background and text of a page frame (tk:header, tk:sidebar, tk:aside, tk:footer) for a variant:
     * none, accent, inverse, strong, subtle, ghost, a palette name, or the light gray default. Accent, inverse and a
     * color add tallkit-frame, which lets nav items and plain buttons inside take the frame's text and focus color
     * (colors.css).
     */
    public function frameClasses(?string $variant): string
    {
        return match ($variant) {
            'none' => '',
            // tallkit-frame: nav, text and plain buttons inside take the frame's text color,
            // and focus uses it (colors.css).
            'accent' => 'tallkit-frame bg-[var(--color-accent)] text-[var(--color-accent-foreground)]',
            'inverse' => 'tallkit-frame bg-zinc-800 dark:bg-zinc-100 [:where(&)]:text-white/85 dark:[:where(&)]:text-zinc-900',
            'strong' => 'bg-zinc-200 dark:bg-zinc-950 [:where(&)]:text-zinc-900 dark:[:where(&)]:text-white',
            'subtle' => 'bg-white dark:bg-zinc-900 [:where(&)]:text-zinc-700/70 dark:[:where(&)]:text-white/70',
            'ghost' => 'bg-transparent [:where(&)]:text-zinc-800/85 dark:[:where(&)]:text-white/85',
            default => $this->frameBackground($variant) ?? 'bg-zinc-50 dark:bg-zinc-800 [:where(&)]:text-zinc-800/85 dark:[:where(&)]:text-white/85',
        };
    }

    /**
     * Internal: the box of a card, shared by tk:card and the card variant of tk:status, tk:comment and
     * tk:timeline.item: a white panel with a faint border and a small shadow, or a known color's border and soft
     * background. tk:card's `outline` keeps the border only, `filled` the background only (gray, or the color's soft
     * one) and `ghost` nothing. The white background is in :where() so a class beats it.
     */
    public function cardClasses(?string $color = null, ?string $variant = null): string
    {
        return match ($variant) {
            'outline' => $this->colorClass($color, 'border border-(--tallkit-border)')
                ?? 'border border-zinc-200 dark:border-white/10',
            'filled' => $this->colorClass($color, 'bg-(--tallkit-soft)') ?? 'bg-zinc-50 dark:bg-white/5',
            'ghost' => '',
            default => $this->colorClass($color, 'border border-(--tallkit-border) bg-(--tallkit-soft)')
                ?? '[:where(&)]:bg-white dark:[:where(&)]:bg-zinc-800 border border-zinc-100 dark:border-white/10 shadow-sm',
        };
    }

    /**
     * Internal: the color's soft background with its hover shade, the hover only when the element matches $as (a CSS
     * selector, "a" by default); null for an unknown color.
     */
    public function mutedBackground(?string $color, string $as = 'a'): ?string
    {
        return $this->colorClass($color, "bg-(--tallkit-soft) [&:is({$as})]:hover:bg-(--tallkit-soft-hover)");
    }

    /**
     * Internal: the text color that goes on the soft background; null for an unknown color.
     */
    public function mutedText(?string $color): ?string
    {
        return $this->colorClass($color, 'text-(--tallkit-on-soft)');
    }

    /**
     * Internal: the zinc text of a variant (emphasis, strong, subtle, muted, or the default) in light and dark, each
     * class with $prefix (a variant such as "hover:") when given.
     */
    public function neutralText(?string $variant = null, ?string $prefix = null): string
    {
        $value = match ($variant) {
            'emphasis' => 'text-zinc-900 dark:text-white',
            'strong' => 'text-zinc-800 dark:text-white',
            'subtle' => 'text-zinc-500 dark:text-zinc-400',
            'muted' => 'text-zinc-500 dark:text-zinc-400',
            default => 'text-zinc-700 dark:text-white/80',
        };

        return $prefix ? str_replace('text-', "{$prefix}text-", $value) : $value;
    }

    /**
     * Internal: the translucent zinc background of a variant (faint, strong, or the default) in light and dark, each
     * class with $prefix when given.
     */
    public function neutralBackground(?string $variant = null, ?string $prefix = null): string
    {
        $value = match ($variant) {
            'faint' => 'bg-zinc-800/5 dark:bg-white/10',
            'strong' => 'bg-zinc-800/20 dark:bg-white/20',
            default => 'bg-zinc-800/10 dark:bg-white/10',
        };

        return $prefix ? str_replace('bg-', "{$prefix}bg-", $value) : $value;
    }

    /**
     * Internal: a solid button in the color: the solid fill, its hover shade, also while [data-active]; null for an
     * unknown color.
     */
    public function interactiveBackground(?string $color): ?string
    {
        return $this->colorClass($color, '
            bg-(--tallkit-solid) text-(--tallkit-on-solid)
            hover:bg-(--tallkit-solid-hover) [&[data-active]]:bg-(--tallkit-solid-hover)
        ');
    }

    /**
     * Internal: the color's solid fill and text, with the hover shade only when the element matches $as ("button" by
     * default); null for an unknown color.
     */
    public function solidBackground(?string $color, string $as = 'button'): ?string
    {
        return $this->colorClass($color, "bg-(--tallkit-solid) text-(--tallkit-on-solid) [&:is({$as})]:hover:bg-(--tallkit-solid-hover)");
    }

    /**
     * Internal: the color's pastel background and text (an avatar's initials); null for an unknown color.
     */
    public function pastelBackground(?string $color): ?string
    {
        return $this->colorClass($color, 'bg-(--tallkit-pastel) text-(--tallkit-on-pastel)');
    }

    /**
     * Internal: the focus ring on a range input's thumb, for WebKit and Firefox; null for an unknown color.
     */
    public function sliderFocusRing(?string $color): ?string
    {
        return $this->colorClass($color, '
            focus-visible:[&::-webkit-slider-thumb]:outline-(--tallkit-ring) focus-visible:[&::-webkit-slider-thumb]:ring-(--tallkit-ring-soft)
            focus-visible:[&::-moz-range-thumb]:outline-(--tallkit-ring) focus-visible:[&::-moz-range-thumb]:ring-(--tallkit-ring-soft)
        ');
    }
}
