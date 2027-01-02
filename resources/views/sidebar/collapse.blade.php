@props([
    ...TALLKit::elementProps(),
    'name' => null,
])
<tk:button
    x-data="{ collapsed: false }"
    x-on:click="$dispatch({{ Js::from(TALLKit::eventName('sidebar-collapse')) }}, { name: {{ Js::from($name) }} })"
    :attributes="$attributes->withElementProps(get_defined_vars())->classes('shrink-0 max-lg:hidden')->withDataKey('sidebar-collapse', $name ?? true)->merge([
        'x-on:'.TALLKit::eventName('sidebar-collapsed').'.window' => '($event.detail.name ?? null) === '.Js::from($name).' && (collapsed = $event.detail.collapsed)',
    ])"
    variant="subtle"
    x-tooltip="collapsed ? {{ Js::from(__('Expand sidebar')) }} : {{ Js::from(__('Collapse sidebar')) }}"
    ::aria-label="collapsed ? {{ Js::from(__('Expand sidebar')) }} : {{ Js::from(__('Collapse sidebar')) }}"
    ::aria-expanded="! collapsed"
    :aria-controls="TALLKit::elementId(prefix: 'sidebar', name: $name ?? 'main')"
    icon="mdi:chevron-double-left"
    icon:class="transition-transform rtl:-scale-x-100 in-data-collapsed:rotate-180 rtl:in-data-collapsed:rotate-0"
>
    {{ $slot }}
</tk:button>
