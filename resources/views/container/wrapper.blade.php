@props([
    'container' => null,
])
@if ($container)
    <tk:container
        :$attributes
        :size="TALLKit::stringValue($container)"
    > {{ $slot }} </tk:container>
@else
    {{ $slot }}
@endif
