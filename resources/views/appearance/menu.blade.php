@props([
    'control' => null,
    'items' => null,
])
@php
    $hasMenu = $items || TALLKit::rendersSlot($slot);
@endphp

@if ($control === 'toggle' || (($control === null || $control === true) && ! $hasMenu))
    {{-- Without a menu the toggle is the root element, so it also takes the attributes on the tag. --}}
    <tk:appearance.toggle
        :attributes="$hasMenu
            ? $attributes->prefixed('toggle:')
            : TALLKit::attributesMerge($attributes->whereDoesntStartWith(['toggle:', 'menu-item:']), $attributes->prefixed('toggle:'))"
    />
@endif

@if ($hasMenu)
    <tk:avatar.menu
        :attributes="$attributes->withProps(get_defined_vars(), ['keepOpen' => null])->whereDoesntStartWith(['toggle:', 'menu-item:'])"
        :$items
    >
        {{ $slot ?? '' }}

        @if ($control === 'selector' || $control === null || $control === true)
            <x-slot:prepend>
                <tk:appearance.menu-item :attributes="$attributes->prefixed('menu-item:')" />

                <tk:menu.separator />
            </x-slot:prepend>
        @endif
    </tk:avatar.menu>
@endif
