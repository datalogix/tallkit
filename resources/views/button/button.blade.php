@aware(['size'])
@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'type' => null,
    'href' => null,
    'loading' => null,
    'circle' => null,
    'square' => null,
    'variant' => null,
    'tooltip' => null,
    'color' => null,
])
@php
    // soft is the surface vocabulary's name for the tinted look buttons call filled.
    $variant = $variant === 'soft' ? 'filled' : $variant;
    [$variant, $color] = match (true) {
        (bool) $variant => [$variant, $color],
        in_array($color, ['accent', 'inverse'], true) => [$color, null],
        default => ['outline', $color],
    };
    $attributes = $variant === 'danger' ? TALLKit::withDangerConfirm($attributes) : $attributes;
    $isColored = $color
        && TALLKit::isColor($color)
        && ! in_array($color, ['slate', 'gray', 'zinc', 'stone'], true)
        && in_array($variant, ['filled', 'outline', 'ghost', 'subtle'], true);
    $solidColor = match (true) {
        $variant === 'primary' && TALLKit::isColor($color) => $color,
        in_array($variant, ['info', 'success', 'danger', 'warning'], true) => ['info' => 'blue', 'success' => 'green', 'danger' => 'red', 'warning' => 'yellow'][$variant],
        default => null,
    };
    $hasContent = TALLKit::hasContent($slot, $label);
    $square ??= ! ($hasContent || TALLKit::hasContent($badge));
    $isTypeSubmitAndNotDisabledOnRender = $type === 'submit' && ! $attributes->hasAny(['disabled', ':disabled', 'x-bind:disabled']);
    $click = $attributes->whereStartsWith('wire:click')->first() ?? ($href ? null : $attributes->get('action'));
    $isJsMethod = Str::startsWith((string) $click, '$js.');
    $loading ??= $isTypeSubmitAndNotDisabledOnRender || $click && ! $isJsMethod;

    if ($loading && $type !== 'submit' && ! $isJsMethod) {
        $attributes = $attributes->merge(['wire:loading.attr' => TALLKit::dataKey(name: 'button-loading')]);

        if ($click && ! $attributes->has('wire:target') && $attributes->get('wire:loading.attr') === TALLKit::dataKey(name: 'button-loading')) {
            // Not escaped again: the bag holds wire:click (or action) escaped once, and wire:target must match it.
            $attributes = $attributes->merge(['wire:target' => $click], escape: false);
        }
    } else {
        $attributes = $attributes->merge([TALLKit::dataKey(name: 'button-loading') => $loading]);
    }
@endphp
<tk:element
    kind="button"
    :type="$type ?? 'button'"
    :icon:size="TALLKit::shiftSize(size: $size)"
    :icon-trailing:size="TALLKit::shiftSize(size: $size)"
    :badge:size="TALLKit::shiftSize(size: $size)"
    :content:class="($loading && $hasContent) || TALLKit::hasContent($badge, $iconTrailing) ? 'flex-1' : null"
    :attributes="$attributes->withElementProps(get_defined_vars(), ['href' => null, 'tooltip' => null])
        ->whereDoesntStartWith(['loading-indicator:', 'loading:'])
        ->classes([
            '
                [:where(&)]:relative [:where(&)]:justify-center [:where(&)]:align-middle
                [:where(&)]:font-medium [:where(&)]:whitespace-nowrap
                [:where(&)]:disabled:opacity-disabled [:where(&)]:aria-disabled:opacity-disabled
                [:where(&)]:aria-disabled:cursor-default [:where(&)]:disabled:cursor-default
                [:where(&)]:transition [:where(&)]:overflow-hidden
                [&_[data-tallkit-icon]]:shrink-0
                forced-colors:border
            ',
            TALLKit::fontSize(size: $size),
            TALLKit::gap(size: $size),
            ...match ($variant) {
                'none' => [],
                default => [
                    TALLKit::roundedSize(size: $circle ? 'full': $size),
                    TALLKit::height(size: $size),
                    // A squeezed row (a header at phone width) would narrow an icon-only button below its height.
                    $square
                        ? TALLKit::width(size: $size).' [:where(&)]:shrink-0'
                        : TALLKit::paddingInline(size: $size, mode: 'largest'),
                ],
            },
            $isColored ? 'tallkit-color-'.$color : null,
            ! $isColored && in_array($variant, ['ghost', 'subtle', 'none'], true) ? 'tallkit-plain' : null,
            match (true) {
                $isColored && in_array($variant, ['filled', 'outline']) => '[:where(&)]:text-(--tallkit-on-soft)',
                $isColored && in_array($variant, ['ghost', 'subtle']) => '
                    [:where(&)]:text-(--tallkit-text)
                    [:where(&:not(:disabled,[aria-disabled=true]))]:hover:text-(--tallkit-on-soft) [:where(&)]:[&[data-active]]:text-(--tallkit-on-soft)
                ',
                $solidColor !== null => null,
                $variant === 'primary' => '[:where(&)]:text-[var(--color-accent-foreground)]',
                default => match ($variant) {
                    'accent' => '[:where(&)]:text-[var(--color-accent-foreground)]',
                    'filled', 'outline', 'ghost' => TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:'),
                    'inverse' => '[:where(&)]:text-white dark:[:where(&)]:text-zinc-800',
                    'subtle', 'none' => '
                        [:where(&)]:text-zinc-600
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:text-zinc-800
                        [:where(&)]:[&[data-active]]:text-zinc-800

                        dark:[:where(&)]:text-zinc-300
                        dark:[:where(&:not(:disabled,[aria-disabled=true]))]:hover:text-white
                        dark:[:where(&)]:[&[data-active]]:text-white
                    ',
                    default => '[:where(&)]:text-white',
                },
            },
            match (true) {
                $isColored && $variant === 'outline' => '[:where(&)]:border [:where(&)]:border-(--tallkit-border)',
                default => match ($variant) {
                    'outline' => '
                        [:where(&)]:border
                        [:where(&)]:border-b-zinc-300/80

                        [:where(&)]:border-zinc-200
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:border-zinc-200
                        [:where(&)]:[&[data-active]]:border-zinc-200

                        dark:[:where(&)]:border-white/10
                        dark:[:where(&:not(:disabled,[aria-disabled=true]))]:hover:border-white/10
                        dark:[:where(&)]:[&[data-active]]:border-white/10
                    ',
                    'inverse', 'filled', 'subtle', 'ghost', 'none' => '',
                    default => '[:where(&)]:border [:where(&)]:border-black/10',
                },
            },
            match (true) {
                $isColored && $variant === 'filled' => TALLKit::mutedBackground(color: $color, as: $href ? 'a' : 'button'),
                $isColored && $variant === 'outline' => '
                    [:where(&)]:bg-white dark:[:where(&)]:bg-zinc-700
                    [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-(--tallkit-soft) [:where(&)]:[&[data-active]]:bg-(--tallkit-soft)
                ',
                $isColored && $variant === 'ghost' => '
                    [:where(&)]:bg-transparent
                    [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-(--tallkit-soft) [:where(&)]:[&[data-active]]:bg-(--tallkit-soft)
                ',
                $isColored && $variant === 'subtle' => '
                    [:where(&)]:bg-transparent
                    [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-(--tallkit-faint) [:where(&)]:[&[data-active]]:bg-(--tallkit-faint)
                ',
                $solidColor !== null => TALLKit::solidBackground(color: $solidColor, interactive: true),
                $variant === 'primary' => '
                    [:where(&)]:bg-[var(--color-accent)]
                    [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_30%)]
                    [:where(&)]:[&[data-active]]:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_30%)]
                ',
                default => match ($variant) {
                    'accent' => '
                        [:where(&)]:bg-[var(--color-accent)]
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_30%)]
                        [:where(&)]:[&[data-active]]:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_30%)]
                    ',
                    'inverse' => '
                        [:where(&)]:bg-zinc-700
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-zinc-600/75
                        [:where(&)]:[&[data-active]]:bg-zinc-600/75

                        dark:[:where(&)]:bg-zinc-200
                        dark:[:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-zinc-300/75
                        dark:[:where(&)]:[&[data-active]]:bg-zinc-300/75
                    ',
                    'outline' => '
                        [:where(&)]:bg-white
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-zinc-800/5
                        [:where(&)]:[&[data-active]]:bg-zinc-800/5

                        dark:[:where(&)]:bg-zinc-700
                        dark:[:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-zinc-600/85
                        dark:[:where(&)]:[&[data-active]]:bg-zinc-600/85
                    ',
                    'filled' => '
                        [:where(&)]:bg-zinc-800/5
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-zinc-800/15
                        [:where(&)]:[&[data-active]]:bg-zinc-800/15

                        dark:[:where(&)]:bg-white/10
                        dark:[:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-white/20
                        dark:[:where(&)]:[&[data-active]]:bg-white/20
                    ',
                    'subtle', 'ghost' => '
                        [:where(&)]:bg-transparent
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-zinc-800/10
                        [:where(&)]:[&[data-active]]:bg-zinc-800/10

                        dark:[:where(&)]:bg-transparent
                        dark:[:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-white/10
                        dark:[:where(&)]:[&[data-active]]:bg-white/10
                    ',
                    'none' => 'bg-transparent',
                    default => '
                        [:where(&)]:border
                        [:where(&)]:border-b-zinc-300/80

                        [:where(&)]:text-zinc-800
                        [:where(&)]:bg-white
                        [:where(&)]:border-zinc-200
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-zinc-800/5
                        [:where(&:not(:disabled,[aria-disabled=true]))]:hover:border-zinc-200
                        [:where(&)]:[&[data-active]]:bg-zinc-800/5
                        [:where(&)]:[&[data-active]]:border-zinc-200

                        dark:[:where(&)]:text-white
                        dark:[:where(&)]:bg-zinc-700
                        dark:[:where(&)]:border-white/10
                        dark:[:where(&:not(:disabled,[aria-disabled=true]))]:hover:bg-zinc-600/85
                        dark:[:where(&:not(:disabled,[aria-disabled=true]))]:hover:border-white/10
                        dark:[:where(&)]:[&[data-active]]:bg-zinc-600/85
                        dark:[:where(&)]:[&[data-active]]:border-white/10
                    ',
                },
            },
            match ($variant) {
                'accent' => 'shadow-[inset_0px_1px_--theme(--color-white/.2)]',
                'filled', 'ghost', 'subtle', 'none' => '',
                default => 'shadow',
            },
            match ($variant) {
                'accent' => '[:is([data-tallkit-button-group]>&:not(:last-child),_[data-tallkit-button-group]_:not(:last-child)>&):not([popover]_*)]:border-e-[color-mix(in_srgb,var(--color-accent-foreground),transparent_70%)]',
                'filled' => '[[data-tallkit-button-group]_&:not([popover]_*)]:border-e [:is([data-tallkit-button-group]>&:last-child,_[data-tallkit-button-group]_:last-child>&):not([popover]_*)]:border-e-0 [[data-tallkit-button-group]_&:not([popover]_*)]:border-zinc-200/80 dark:[[data-tallkit-button-group]_&:not([popover]_*)]:border-zinc-800',
                'inverse', 'outline' => '[[data-tallkit-button-group]_&:not([popover]_*)]:border-s-0 [:is([data-tallkit-button-group]>&:first-child,_[data-tallkit-button-group]_:first-child>&):not([popover]_*)]:border-s-[1px]',
                'danger' => '[[data-tallkit-button-group]_&:not([popover]_*)]:border-e [:is([data-tallkit-button-group]>&:last-child,_[data-tallkit-button-group]_:last-child>&):not([popover]_*)]:border-e-0 [[data-tallkit-button-group]_&:not([popover]_*)]:border-red-200/80 dark:[[data-tallkit-button-group]_&:not([popover]_*)]:border-red-800',
                default => '',
            },
        ])
        ->when($loading, fn ($attrs) => $attrs->classes(
            '*:transition-opacity',
            $type === 'submit' ? '[&[disabled]>:not([data-tallkit-button-loading-indicator])]:opacity-0' : '[&[data-tallkit-button-loading]>:not([data-tallkit-button-loading-indicator])]:opacity-0',
            $type === 'submit' ? '[&[disabled]>[data-tallkit-button-loading-indicator]]:opacity-100' : '[&[data-tallkit-button-loading]>[data-tallkit-button-loading-indicator]]:opacity-100',
            $type === 'submit' ? '[&[disabled]]:pointer-events-none' : 'data-tallkit-button-loading:pointer-events-none',
        ))
        ->merge([TALLKit::dataKey(name: 'group-target') => ! in_array($variant, ['subtle', 'ghost'])])
    "
>
    @if ($loading)
        <x-slot:prepend>
            <span {{
                $attributes->prefixed('loading-indicator:')
                    ->withDataKey('button-loading-indicator')
                    ->classes('absolute inset-0 flex items-center justify-center opacity-0')
                    ->merge(['aria-hidden' => 'true'])
            }}>
                <tk:loading
                    :attributes="$attributes->prefixed('loading:')"
                    :variant="is_string($loading) ? $loading : null"
                    :size="TALLKit::shiftSize(size: $size)"
                />
            </span>

            {{ $prepend }}
        </x-slot:prepend>
    @endif

    {{ $slot }}
</tk:element>
