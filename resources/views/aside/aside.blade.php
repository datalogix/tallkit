@props([
    'sticky' => null,
    'variant' => null,
    'ariaLabel' => null,
])
@php
    // Left out (or unknown), the aside has no background; the neutral ones keep its border, the others are a frame.
    $frame = in_array($variant, ['subtle', 'strong', 'inverse', 'accent', 'ghost', 'none'], true) || TALLKit::isColor($variant);
    $bordered = ! $frame || in_array($variant, ['subtle', 'strong'], true);
@endphp
<aside
    {{
        $attributes
            ->dataKey('aside')
            ->classes(
                '
                    [grid-area:aside]
                    [:where(&)]:w-64 p-4
                    max-lg:w-auto!
                ',
                $frame ? TALLKit::frameClasses($variant) : null,
                $bordered
                    ? '
                        border-l rtl:border-l-0 rtl:border-r border-zinc-300 dark:border-zinc-700
                        max-lg:border-l-0 max-lg:rtl:border-r-0 max-lg:border-t
                    '
                    : null,
            )
            ->when($sticky, fn ($attrs) => $attrs->classes('lg:overflow-y-auto lg:overscroll-contain max-lg:static! max-lg:max-h-none!'))
            ->ariaLabel($ariaLabel)
            ->merge([
                'x-data' => $sticky ? 'aside' : null,
                'wire:ignore.self' => $sticky ? true : null,
            ])
    }}
>
    {{ $slot }}
</aside>
