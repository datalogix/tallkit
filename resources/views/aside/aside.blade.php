@props([
    'sticky' => null,
    'variant' => null,
    'color' => null,
    'scheme' => null,
    'ariaLabel' => null,
])
@php
    $variant = TALLKit::isColor($color) ? $color : $variant;
    $frame = in_array($variant, ['subtle', 'strong', 'ghost', 'none'], true) || TALLKit::isColor($variant);
    $bordered = ! $frame || in_array($variant, ['subtle', 'strong'], true);
@endphp
<aside
    {{
        $attributes
            ->withDataKey('aside')
            ->classes(
                '
                    [grid-area:aside]
                    [:where(&)]:w-64 p-4
                    max-lg:w-auto!
                ',
                $frame ? TALLKit::frameClasses($variant, $scheme) : TALLKit::schemeClass($scheme),
                $bordered ? 'border-l rtl:border-l-0 rtl:border-r border-zinc-300 dark:border-zinc-700 max-lg:border-l-0 max-lg:rtl:border-r-0 max-lg:border-t' : null,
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
