@aware(['size', 'animation'])
@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'keepOpen' => null,
    'animation' => null,
])
<div
    wire:ignore.self
    x-data="submenu"
    {{ $attributes->prefixed('container:') }}
>
    <tk:menu.item
        :attributes="$attributes->withElementProps(get_defined_vars())->except(['iconTrailing', 'icon-trailing:class'])->whereDoesntStartWith(['container:', 'menu:'])"
        :$size
        keepOpen
        iconTrailing="mdi:chevron-right"
        :icon-trailing:class="TALLKit::classes('rtl:rotate-180', $attributes->get('icon-trailing:class'))"
    />

    <tk:menu
        :attributes="$attributes->prefixed('menu:')"
        :$size
        :$keepOpen
        :$animation
    > {{ $slot }} </tk:menu>
</div>
