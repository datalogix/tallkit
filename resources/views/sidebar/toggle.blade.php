@props([
    ...TALLKit::elementProps(),
    'name' => null,
])
<tk:button
    x-data="{ expanded: false }"
    x-on:click="$dispatch({{ Js::from(TALLKit::eventName('sidebar-toggle')) }}, { name: {{ Js::from($name) }} })"
    :attributes="$attributes->withElementProps(get_defined_vars())->classes('shrink-0')->withDataKey('sidebar-toggle', $name ?? true)->merge([
        'x-on:'.TALLKit::eventName('sidebar-state').'.window' => '($event.detail.name ?? null) === '.Js::from($name).' && (expanded = $event.detail.opened)',
    ])"
    variant="subtle"
    tooltip="Toggle sidebar"
    ::aria-expanded="expanded"
    :aria-controls="TALLKit::elementId(prefix: 'sidebar', name: $name ?? 'main')"
    icon="mdi:menu"
>
    {{ $slot }}
</tk:button>
