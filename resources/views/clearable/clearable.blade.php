@props([
    ...TALLKit::elementProps(),
    'label' => null,
    'action' => null,
])
<tk:button
    :touch="false"
    wire:ignore.self
    x-cloak
    x-data="clearable({{ Js::from($action) }})"
    :$label
    :attributes="$attributes->withElementProps(get_defined_vars())
        ->classes(
            '
                min-w-6 min-h-6
                [[data-tallkit-field-control]:has([data-tallkit-input]:placeholder-shown)_&]:hidden
                [[data-tallkit-field-control]:has([data-tallkit-input]:disabled)_&]:hidden
                [[data-tallkit-field-control]:has([data-tallkit-input][readonly])_&]:hidden
            '
        )"
    variant="none"
    icon="mdi:close"
    :tooltip="TALLKit::hasContent($label, $slot) ? null : 'Clear input'"
>
    {{ $slot }}
</tk:button>
