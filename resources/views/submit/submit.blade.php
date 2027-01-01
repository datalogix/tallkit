@props([
    ...TALLKit::elementProps(),
    'label' => null,
])
@php
    // The default label names the button only without a slot: with one, it would become its aria-label.
    $label ??= TALLKit::hasContent($slot) ? null : 'Send';
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars())->except('type')"
    type="submit"
>
    {{ $slot }}
</tk:button>
