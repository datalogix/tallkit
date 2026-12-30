@props([
    'name' => null,
    'sticky' => null,
    'stashable' => null,
    'collapsible' => null,
    'persist' => null,
    'scrollToCurrent' => true,
    'variant' => null,
    'color' => null,
    'scheme' => null,
    'ariaLabel' => null,
])
@php
    $variant = TALLKit::isColor($color) ? $color : $variant;
    $persistKey = $persist && TALLKit::isLivewireInstalled()
        ? (is_string($persist) ? $persist : 'sidebar-'.($name ?? 'main'))
        : null;
@endphp
{{--
    The same wrapper as @persist, marked so layout.css can give it display: contents (the sidebar stays a
    cell of the layout grid). It holds the backdrop too, which styles itself after the sidebar right after it.
    Not x-persist on the sidebar itself: Livewire destroys the Alpine data of the persisted element.
--}}
@if ($persistKey)
    @php(app('livewire')->forceAssetInjection())
    <div
        x-persist="{{ $persistKey }}"
        {{ TALLKit::dataKey('sidebar-persist') }}
    >
@endif
@if ($stashable)
    <tk:sidebar.backdrop
        :attributes="$attributes->prefixed('backdrop:')"
        :$name
    />
@endif
<div
    wire:ignore.self
    x-data="sidebar({{
        Js::from([
            'name' => $name,
            'sticky' => $sticky,
            'stashable' => $stashable,
            'collapsible' => (bool) $collapsible,
            'scrollToCurrent' => (bool) $scrollToCurrent,
            'label' => $stashable ? __('Sidebar') : null,
        ])
    }})"
    data-mobile-cloak
    {{
        $attributes
            ->withDataKey('sidebar')
            ->whereDoesntStartWith(['backdrop:'])
            ->merge([
                'id' => TALLKit::elementId(prefix: 'sidebar', name: $name ?? 'main'),
                'role' => $ariaLabel ? 'region' : null,
            ])
            ->ariaLabel($ariaLabel)
            ->classes(
                '
                    [*:has(>[data-tallkit-main])>&]:[grid-area:sidebar] [*:has(>[data-tallkit-main])>[data-tallkit-sidebar-persist]>&]:[grid-area:sidebar]
                    z-1 flex flex-col gap-4
                    [:where(&)]:w-64 p-4
                    data-collapsed:w-16! data-collapsed:px-2 data-collapsed:overflow-x-hidden transition-[width]
                ',
                match (true) {
                    // Without a background of its own, the drawer gets the page's.
                    in_array($variant, ['ghost', 'none'], true) => 'data-stashed:bg-white dark:data-stashed:bg-zinc-900',
                    in_array($variant, ['subtle', 'strong'], true) => TALLKit::frameClasses($variant, $scheme).' [:where(&)]:border-e [:where(&)]:border-zinc-300 dark:[:where(&)]:border-zinc-700',
                    TALLKit::isColor($variant) => TALLKit::frameClasses($variant, $scheme),
                    default => '
                        [:where(&)]:bg-zinc-50 dark:[:where(&)]:bg-zinc-800
                        [:where(&)]:border-e [:where(&)]:border-zinc-300 dark:[:where(&)]:border-zinc-700
                    ',
                },
                in_array($variant, ['subtle', 'strong'], true) || TALLKit::isColor($variant) ? null : TALLKit::schemeClass($scheme),
            )
            ->when($sticky, fn ($attrs) => $attrs->classes('overflow-y-auto overscroll-contain'))
            ->when($stashable, fn ($attrs) => $attrs->classes(
                '
                    max-lg:data-mobile-cloak:hidden
                    data-show-stashed-sidebar:translate-x-0! lg:translate-x-0!
                    z-20! data-stashed:start-0! data-stashed:fixed! data-stashed:top-0! data-stashed:min-h-dvh! data-stashed:max-h-dvh!
                    data-stashed:overflow-y-auto data-stashed:overscroll-contain
                    -translate-x-full rtl:translate-x-full transition-transform
                ',
            ))
    }}
>
    {{ $slot }}
</div>
@if ($persistKey)
    </div>
@endif
