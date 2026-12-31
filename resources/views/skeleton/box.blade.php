@props([
    'size' => null,
])
{{-- A size makes it a square; without one it takes the width of its container, as tall as the md square (h-9). --}}
<tk:skeleton :attributes="$attributes->classes(TALLKit::hasContent($size) ? TALLKit::widthHeight(size: $size, mode: 'large') : TALLKit::height(size: 'sm'))">
    {{ $slot }}
</tk:skeleton>
