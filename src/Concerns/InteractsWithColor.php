<?php

namespace TALLKit\Concerns;

trait InteractsWithColor
{
    protected array $colors = [
        'red', 'orange', 'amber', 'yellow', 'lime', 'green', 'emerald', 'teal',
        'cyan', 'sky', 'blue', 'indigo', 'violet', 'purple', 'fuchsia', 'pink', 'rose',
        'slate', 'gray', 'zinc', 'stone',
    ];

    protected array $themeColors = ['accent', 'inverse'];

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

    public function colors(): array
    {
        return array_values(array_unique([...$this->colors, ...(array) config('tallkit.colors', [])]));
    }

    private function colorClass(?string $color, string $classes): ?string
    {
        return $this->isColor($color) ? "tallkit-color-{$color} {$classes}" : null;
    }

    public function controlFocusRing(?string $color, bool $expanded = false): ?string
    {
        $selector = $expanded ? '[&:is(:focus-visible,[aria-expanded=true])]:' : 'focus-visible:';

        return $this->colorClass($color, "{$selector}outline-(--tallkit-ring)! {$selector}ring-(--tallkit-ring-soft)!");
    }

    public function controlFocusRingNested(?string $color, bool $expanded = false): ?string
    {
        $selector = $expanded
            ? 'has-[[data-tallkit-control]:is(:focus-visible,[aria-expanded=true])]:'
            : 'has-[[data-tallkit-control]:focus-visible]:';

        return $this->colorClass($color, "{$selector}outline-(--tallkit-ring)! {$selector}ring-(--tallkit-ring-soft)!");
    }

    public function ring(?string $color): ?string
    {
        return $this->colorClass($color, 'ring-(--tallkit-ring)');
    }

    public function faintBackground(?string $color): ?string
    {
        return $this->colorClass($color, 'bg-(--tallkit-faint)');
    }

    public function ringBorder(?string $color): ?string
    {
        return $this->colorClass($color, 'border-(--tallkit-ring)');
    }

    public function checkedBackground(?string $color, bool $wrapped = false): ?string
    {
        return $this->colorClass($color, ($wrapped ? 'has-[input:checked]:' : 'checked:').'bg-(--tallkit-fill)');
    }

    public function checkedForeground(?string $color): ?string
    {
        return $this->colorClass($color, 'text-(--tallkit-on-fill)');
    }

    public function checkedDot(?string $color): ?string
    {
        return $this->colorClass($color, 'bg-(--tallkit-on-fill)');
    }

    public function background(?string $color): ?string
    {
        return $this->colorClass($color, 'bg-(--tallkit-fill) text-(--tallkit-on-fill)');
    }

    public function border(?string $color): ?string
    {
        return $this->colorClass($color, 'border-(--tallkit-fill)');
    }

    public function text(?string $color, ?string $prefix = null): ?string
    {
        return $this->colorClass($color, "{$prefix}text-(--tallkit-text)");
    }

    protected function frameBackground(?string $color): ?string
    {
        return $this->colorClass($color, 'tallkit-frame bg-(--tallkit-frame) text-(--tallkit-on-frame) [--tallkit-frame-ring:var(--tallkit-on-frame)]');
    }

    public function schemeClass(?string $scheme): ?string
    {
        return in_array($scheme, ['dark', 'light'], true) ? "tallkit-scheme-{$scheme}" : null;
    }

    public function frameClasses(?string $variant, ?string $scheme = null): string
    {
        // An inverse frame is the page's opposite by definition: a forced scheme would invert its own background too.
        if ($variant !== 'inverse' && $forced = $this->schemeClass($scheme)) {
            return trim(str_replace('tallkit-scheme-inverse', $forced, $this->frameClasses($variant)).($variant === 'accent' ? '' : ' '.$forced));
        }

        return match ($variant) {
            'none' => '',
            // tallkit-frame: nav, text and plain buttons inside take the frame's text color,
            // and focus uses it (colors.css). The default accent is the page's inverse, so is its content's scheme.
            'accent' => 'tallkit-frame tallkit-frame-accent tallkit-scheme-inverse bg-[var(--color-accent)] text-[var(--color-accent-foreground)]',
            'inverse' => 'tallkit-scheme-inverse bg-zinc-800 dark:bg-zinc-100 [:where(&)]:text-white/85 dark:[:where(&)]:text-zinc-900',
            // Zinc-500, the subtle text, is 3.8:1 on zinc-200: inside, it takes zinc-600's value.
            'strong' => 'bg-zinc-200 dark:bg-zinc-950 [:where(&)]:text-zinc-900 dark:[:where(&)]:text-white not-dark:[--color-zinc-500:var(--color-zinc-600)]',
            'subtle' => 'bg-white dark:bg-zinc-900 [:where(&)]:text-zinc-700/80 dark:[:where(&)]:text-white/70',
            'ghost' => 'bg-transparent [:where(&)]:text-zinc-800/85 dark:[:where(&)]:text-white/85',
            default => $this->frameBackground($variant) ?? 'bg-zinc-50 dark:bg-zinc-800 [:where(&)]:text-zinc-800/85 dark:[:where(&)]:text-white/85',
        };
    }

    // A tint of inverse would be a plain gray: its soft surfaces are inverted instead, as its frames are, content included.
    public function inverseSurface(string $as = 'a'): string
    {
        return "tallkit-scheme-inverse tallkit-color-inverse bg-(--tallkit-frame) text-(--tallkit-on-frame) [&:is({$as})]:hover:bg-(--tallkit-solid)";
    }

    public function cardClasses(?string $color = null, ?string $variant = null, ?string $scheme = null): string
    {
        return match (true) {
            $color === 'inverse' && ! in_array($variant, ['outline', 'ghost'], true) => $this->inverseSurface(),
            default => trim($this->boxClasses($color, $variant).' '.$this->schemeClass($scheme)),
        };
    }

    private function boxClasses(?string $color, ?string $variant): string
    {
        return match ($variant) {
            'outline' => $this->colorClass($color, 'border border-(--tallkit-border)')
                ?? 'border border-zinc-200 dark:border-white/10',
            'soft' => $this->colorClass($color, 'bg-(--tallkit-soft)') ?? 'bg-zinc-50 dark:bg-white/5',
            'ghost' => '',
            default => $this->colorClass($color, 'border border-(--tallkit-border) bg-(--tallkit-soft)')
                // Its own text color: inside a frame it would inherit the frame's light text.
                ?? '[:where(&)]:bg-white dark:[:where(&)]:bg-zinc-800 [:where(&)]:text-zinc-700 dark:[:where(&)]:text-white/70 border border-zinc-100 dark:border-white/10 shadow-sm',
        };
    }

    public function mutedBackground(?string $color, string $as = 'a'): ?string
    {
        return $this->colorClass($color, "bg-(--tallkit-soft) [&:is({$as})]:hover:bg-(--tallkit-soft-hover)");
    }

    public function mutedText(?string $color): ?string
    {
        return $this->colorClass($color, 'text-(--tallkit-on-soft)');
    }

    public function neutralText(?string $variant = null, ?string $prefix = null): string
    {
        $value = match ($variant) {
            'emphasis' => 'text-zinc-900 dark:text-white',
            'strong' => 'text-zinc-800 dark:text-white',
            // A surface where zinc-500 or zinc-400 falls under 4.5:1 (the gray tiles, the zinc-700 popover) sets the variables.
            'subtle' => 'text-[color:var(--tallkit-subtle,var(--color-zinc-500))] dark:text-[color:var(--tallkit-subtle-dark,var(--color-zinc-400))]',
            default => 'text-zinc-700 dark:text-white/80',
        };

        return $prefix ? str_replace('text-', "{$prefix}text-", $value) : $value;
    }

    public function neutralBackground(?string $variant = null, ?string $prefix = null): string
    {
        $value = match ($variant) {
            'faint' => 'bg-zinc-800/5 dark:bg-white/10',
            'strong' => 'bg-zinc-800/20 dark:bg-white/20',
            default => 'bg-zinc-800/10 dark:bg-white/10',
        };

        return $prefix ? str_replace('bg-', "{$prefix}bg-", $value) : $value;
    }

    public function solidBackground(?string $color, string $as = 'button', bool $interactive = false): ?string
    {
        $hover = $interactive
            ? 'hover:bg-(--tallkit-solid-hover) [&[data-active]]:bg-(--tallkit-solid-hover)'
            : "[&:is({$as})]:hover:bg-(--tallkit-solid-hover)";

        return $this->colorClass($color, "bg-(--tallkit-solid) text-(--tallkit-on-solid) {$hover}");
    }

    public function pastelBackground(?string $color): ?string
    {
        return $this->colorClass($color, 'bg-(--tallkit-pastel) text-(--tallkit-on-pastel)');
    }

    public function sliderFocusRing(?string $color): ?string
    {
        return $this->colorClass($color, '
            focus-visible:[&::-webkit-slider-thumb]:outline-(--tallkit-ring) focus-visible:[&::-webkit-slider-thumb]:ring-(--tallkit-ring-soft)
            focus-visible:[&::-moz-range-thumb]:outline-(--tallkit-ring) focus-visible:[&::-moz-range-thumb]:ring-(--tallkit-ring-soft)
        ');
    }
}
