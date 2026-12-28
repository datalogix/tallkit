@props([
    ...TALLKit::elementProps(),
])
<tk:button :attributes="$attributes->withElementProps(get_defined_vars())->withDataKey('modal-close')">
    {{ $slot }}
</tk:button>
