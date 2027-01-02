@props([
    ...TALLKit::elementProps(),
    'info' => null,
])
{{-- Keep this list alike field.wrapper's $shows, or a help or description with only that prop won't show. --}}
@if (TALLKit::rendersSlot($slot) || TALLKit::hasContent($label, $icon, $prefix, $suffix, $iconTrailing, $info, $badge, $prepend, $append, $kbd))
    <tk:element
        :attributes="$attributes->withElementProps(get_defined_vars())"
        :$info
    > {{ $slot }} </tk:element>
@endif
