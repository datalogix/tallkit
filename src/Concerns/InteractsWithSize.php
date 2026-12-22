<?php

namespace TALLKit\Concerns;

trait InteractsWithSize
{
    /**
     * Internal: the max-width of a container by size (xs is max-w-xl ... 3xl is 96rem, full is none); anything else,
     * true included, is max-w-7xl. In :where() so the app's class beats it.
     */
    public function containerWidth(string|bool|null $size): string
    {
        return match ($size) {
            'xs' => '[:where(&)]:max-w-xl',
            'sm' => '[:where(&)]:max-w-2xl',
            'md' => '[:where(&)]:max-w-4xl',
            'lg' => '[:where(&)]:max-w-5xl',
            'xl' => '[:where(&)]:max-w-6xl',
            '2xl' => '[:where(&)]:max-w-7xl',
            '3xl' => '[:where(&)]:max-w-[96rem]',
            'full' => '[:where(&)]:max-w-none',
            default => '[:where(&)]:max-w-7xl',
        };
    }

    protected function modeIncrement(?string $mode = null): int
    {
        return match ($mode) {
            'smallest' => -2,
            'small' => -1,
            'large' => 1,
            'largest' => 2,
            default => 0,
        };
    }

    protected function scaleValue(
        ?string $size,
        ?string $mode,
        array $scaleBySize,
    ): string {
        $value = is_string($size) && array_key_exists($size, $scaleBySize)
            ? $scaleBySize[$size]
            : $scaleBySize['md'];

        if (! is_array($value)) {
            return (string) $value;
        }

        return (string) $value[2 + $this->modeIncrement($mode)];
    }

    protected function scaledClass(string $utility, array $scale, ?string $size, ?string $mode): string
    {
        return $this->sizedClass($utility, $this->scaleValue($size, $mode, $scale));
    }

    protected function sizedClass(string $utility, string $value): string
    {
        // Tailwind 4 already writes space-x/space-y inside :where(), and a [:where(&)] variant would sort after the app's
        // plain class: without the prefix, tailwind-merge drops the component's spacing when the app passes its own.
        return (str_starts_with($utility, 'space-') ? '' : '[:where(&)]:').$utility.'-'.$value;
    }

    /**
     * Internal: the size $move steps along xs ... 3xl (one smaller by default), held at both ends; an unknown or null
     * size counts as md.
     */
    public function adjustSize(?string $size = null, int $move = -1): string
    {
        $sizes = ['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'];
        $index = array_search($size, $sizes, true);

        return $sizes[max(0, min(6, ($index === false ? 2 : $index) + $move))];
    }

    /**
     * Internal: the text size class of a size (md is text-sm), moved along the scale by $mode (smallest, small, large,
     * largest), plus the matching font weight with $weight. In :where() so the app's class beats it.
     */
    public function fontSize(
        ?string $size = null,
        ?string $mode = null,
        ?bool $weight = null,
    ): string {
        $sizes = ['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'];
        $textScale = [
            'text-[0.5rem]',
            'text-[0.625rem]',
            'text-[0.6875rem]',
            'text-xs',
            'text-sm',
            'text-base',
            'text-lg',
            'text-xl',
            'text-2xl',
            'text-3xl',
            'text-4xl',
        ];
        $weightScale = [
            'font-extralight',
            'font-light',
            'font-normal',
            'font-medium',
            'font-semibold',
            'font-bold',
            'font-extrabold',
        ];

        $increment = $this->modeIncrement($mode);
        $sizeIndex = array_search($size, $sizes, true);
        $sizeIndex = $sizeIndex === false ? 2 : $sizeIndex;

        $textIndex = max(0, min(count($textScale) - 1, $sizeIndex + 2 + $increment));
        $textClass = '[:where(&)]:'.$textScale[$textIndex];

        if (! $weight) {
            return $textClass;
        }

        $weightIndex = max(0, min(count($weightScale) - 1, $sizeIndex + 2 + $increment));

        return $textClass.' [:where(&)]:'.$weightScale[$weightIndex];
    }

    protected function dimensionScale(): array
    {
        return [
            'xs' => ['2', '4', '8', '10', '14'],
            'sm' => ['2.5', '5', '9', '12', '18'],
            'md' => ['3', '6', '10', '14', '22'],
            'lg' => ['3.5', '7', '12', '16', '26'],
            'xl' => ['4', '8', '14', '18', '30'],
            '2xl' => ['4.5', '9', '16', '20', '36'],
            '3xl' => ['5', '10', '18', '22', '40'],
            'none' => '0',
            'full' => 'full',
        ];
    }

    /**
     * Internal: the w-* class of a size, one of five steps by $mode (smallest ... largest); none and full are w-0 and
     * w-full, an unknown size is md. The sized classes below work the same way, in :where() so the app's class beats
     * them.
     */
    public function width(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('w', $this->dimensionScale(), $size, $mode);
    }

    /**
     * Internal: the h-* class of a size, on the same scale as width().
     */
    public function height(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('h', $this->dimensionScale(), $size, $mode);
    }

    /**
     * Internal: the size-* class (width and height) of a size, by $mode; none and full are size-0 and size-full.
     */
    public function widthHeight(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('size', [
            'xs' => ['2', '3', '4', '6', '8'],
            'sm' => ['2.5', '3.5', '5', '7', '10'],
            'md' => ['3', '4', '6', '9', '12'],
            'lg' => ['3.5', '5', '7', '10', '16'],
            'xl' => ['4', '5.5', '8', '12', '20'],
            '2xl' => ['4.5', '6', '9', '14', '24'],
            '3xl' => ['5', '7', '10', '16', '28'],
            'none' => '0',
            'full' => 'full',
        ], $size, $mode);
    }

    /**
     * Internal: sizes the icons inside the element (its descendants with the icon data key), not the element: a
     * [&_[data-tallkit-icon]]:size-* class by size and $mode.
     */
    public function iconSize(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        $value = $this->scaleValue($size, $mode, [
            'xs' => ['2', '2.5', '3', '3.5', '4'],
            'sm' => ['2.5', '3', '3.5', '4', '4.5'],
            'md' => ['3', '3.5', '4', '4.5', '5'],
            'lg' => ['3.5', '4', '4.5', '5', '5.5'],
            'xl' => ['4', '4.5', '5', '5.5', '6'],
            '2xl' => ['4.5', '5', '5.5', '6', '7'],
            '3xl' => ['5', '5.5', '6', '7', '8'],
            'none' => '0',
            'full' => 'full',
        ]);

        return '[&_['.$this->dataKey('icon').']]:size-'.$value;
    }

    /**
     * Internal: the corner radius of a size, by $mode; with $after and $before, the ::after and ::before
     * pseudo-elements get the same radius.
     */
    public function roundedSize(
        ?string $size = null,
        ?string $mode = null,
        ?bool $after = null,
        ?bool $before = null,
    ): string {
        $value = $this->scaleValue($size, $mode, [
            'xs' => ['rounded-none', 'rounded-xs', 'rounded-sm', 'rounded-md', 'rounded-lg'],
            'sm' => ['rounded-xs', 'rounded-xs', 'rounded-sm', 'rounded-md', 'rounded-lg'],
            'md' => ['rounded-xs', 'rounded-sm', 'rounded-md', 'rounded-lg', 'rounded-xl'],
            'lg' => ['rounded-sm', 'rounded-sm', 'rounded-md', 'rounded-lg', 'rounded-xl'],
            'xl' => ['rounded-sm', 'rounded-md', 'rounded-lg', 'rounded-xl', 'rounded-2xl'],
            '2xl' => ['rounded-sm', 'rounded-md', 'rounded-lg', 'rounded-xl', 'rounded-2xl'],
            '3xl' => ['rounded-md', 'rounded-lg', 'rounded-xl', 'rounded-2xl', 'rounded-3xl'],
            'none' => 'rounded-none',
            'full' => 'rounded-full',
        ]);

        return '[:where(&)]:'.$value.($after ? ' after:'.$value : '').($before ? ' before:'.$value : '');
    }

    /**
     * Internal: the p-* class of a size, by $mode; none is p-0.
     */
    public function padding(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('p', [
            'xs' => ['1', '1.5', '2', '2.5', '3'],
            'sm' => ['1.5', '2', '2.5', '3', '3.5'],
            'md' => ['2', '2.5', '3', '3.5', '4'],
            'lg' => ['2.5', '3', '3.5', '4', '5'],
            'xl' => ['3', '3.5', '4', '5', '6'],
            '2xl' => ['3.5', '4', '5', '6', '7'],
            '3xl' => ['4', '5', '6', '7', '8'],
            'none' => '0',
        ], $size, $mode);
    }

    /**
     * Internal: the px-* class of a size, by $mode; none is px-0.
     */
    public function paddingInline(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('px', [
            'xs' => ['px', '0.5', '1', '1.5', '2'],
            'sm' => ['1', '1.5', '2', '2.5', '3'],
            'md' => ['1.5', '2', '2.5', '3', '3.5'],
            'lg' => ['2', '2.5', '3', '3.5', '4'],
            'xl' => ['2.5', '3', '3.5', '4', '5'],
            '2xl' => ['3', '3.5', '4', '5', '6'],
            '3xl' => ['3.5', '4', '5', '6', '7'],
            'none' => '0',
        ], $size, $mode);
    }

    protected function spacingScale(): array
    {
        return [
            'xs' => ['px', '0.5', '1', '1.5', '2'],
            'sm' => ['0.5', '1', '1.5', '2', '2.5'],
            'md' => ['1', '1.5', '2', '2.5', '3'],
            'lg' => ['1.5', '2', '2.5', '3', '3.5'],
            'xl' => ['2', '2.5', '3', '3.5', '4'],
            '2xl' => ['2.5', '3', '3.5', '4', '4.5'],
            '3xl' => ['3', '3.5', '4', '4.5', '5'],
            'none' => '0',
        ];
    }

    /**
     * Internal: the py-* class of a size, on the spacing scale shared with the margins, gaps and spaces below.
     */
    public function paddingBlock(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('py', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the ps-* class of a size (the start side, so it follows RTL), on the spacing scale.
     */
    public function paddingStart(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('ps', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the pe-* class of a size (the end side, so it follows RTL), on the spacing scale.
     */
    public function paddingEnd(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('pe', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the mt-* class of a size, on the spacing scale.
     */
    public function marginTop(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('mt', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the mb-* class of a size, on the spacing scale.
     */
    public function marginBottom(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('mb', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the gap-* class of a size, on the spacing scale.
     */
    public function gap(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('gap', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the gap-y-* class of a size, on the spacing scale.
     */
    public function gapBlock(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('gap-y', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the gap-x-* class of a size, on the spacing scale.
     */
    public function gapInline(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('gap-x', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the space-y-* class of a size, on the spacing scale. Without the :where() prefix: Tailwind already
     * writes it there, and tailwind-merge would drop it when the app passes its own.
     */
    public function spaceBlock(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('space-y', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the space-x-* class of a size, on the spacing scale; without the :where() prefix, as spaceBlock().
     */
    public function spaceInline(
        ?string $size = null,
        ?string $mode = null,
    ): string {
        return $this->scaledClass('space-x', $this->spacingScale(), $size, $mode);
    }

    /**
     * Internal: the border classes of a border prop: true is a plain border, none border-0, solid, dashed or dotted a
     * border of that style; anything else (null, false) none.
     */
    public function borderStyle(
        string|bool|null $style = null,
    ): string {
        return match ($style) {
            true => 'border',
            'none' => 'border-0',
            'solid' => 'border border-solid',
            'dashed' => 'border border-dashed',
            'dotted' => 'border border-dotted',
            default => '',
        };
    }

    /**
     * Internal: the $name class for a size from a list of seven values, one per size xs ... 3xl ($values[2] for md and
     * an unknown size): generateClassBySize($size, 'space-y', [4, 5, 6, 7, 8, 9, 10]). Empty when the list has no value
     * for that size.
     */
    public function generateClassBySize(?string $size, string $name, array $values): string
    {
        $value = $this->scaleValue($size, null, [
            'xs' => $values[0] ?? null,
            'sm' => $values[1] ?? null,
            'md' => $values[2] ?? null,
            'lg' => $values[3] ?? null,
            'xl' => $values[4] ?? null,
            '2xl' => $values[5] ?? null,
            '3xl' => $values[6] ?? null,
        ]);

        if ($value === '') {
            return '';
        }

        return $this->sizedClass($name, $value);
    }
}
