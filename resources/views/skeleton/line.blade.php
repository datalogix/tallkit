@props([
    'size' => null,
])
<tk:skeleton :attributes="$attributes->classes(TALLKit::height(size: $size, mode: 'smallest'))">
    {{ $slot }}
</tk:skeleton>
