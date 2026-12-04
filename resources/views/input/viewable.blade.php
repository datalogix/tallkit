@props([
    ...TALLKit::elementProps(),
])
<tk:button
    wire:ignore.self
    x-cloak
    x-data="inputViewable()"
    ::aria-pressed="viewed ? 'true' : 'false'"
    :attributes="$attributes->withElementProps(get_defined_vars())->except(['icon', 'iconTrailing'])
        ->classes('min-w-6 min-h-6')"
    variant="none"
    :tooltip="TALLKit::hasContent($label, $slot) ? null : 'Toggle password visibility'"
    icon="mdi:eye"
    icon:class="hidden"
    icon::class="{ 'hidden': !viewed }"
    iconTrailing="mdi:eye-off"
    icon-trailing:class="hidden"
    icon-trailing::class="{ 'hidden': viewed }"
>
    {{ $slot }}
</tk:button>
