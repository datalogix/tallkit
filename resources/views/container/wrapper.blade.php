@props([
    'container' => null,
])
@if ($container)
    <tk:container
        :$attributes
        :size="TALLKit::stringOr($container)"
    > {{ $slot }} </tk:container>
@else
    {{ $slot }}
@endif
