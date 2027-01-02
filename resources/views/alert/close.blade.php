@props([
    ...TALLKit::elementProps(),
    'icon' => null,
    'size' => null,
])
<tk:button
    :icon="TALLKit::hasContent($slot) ? null : ($icon ?? 'mdi:close')"
    :attributes="$attributes->withElementProps(get_defined_vars())->except('icon')
        ->withDataKey('dismissible')
        ->withDataKey('alert-close')
        ->classes(
            TALLKit::iconSize(size: $size),
            'p-1 focus-visible:ring-2 rounded',
            'text-(--tallkit-on-soft) hover:bg-(--tallkit-soft-hover) focus-visible:ring-(--tallkit-ring)',
        )
    "
    variant="none"
    tooltip="Close"
>
    {{ $slot }}
</tk:button>
