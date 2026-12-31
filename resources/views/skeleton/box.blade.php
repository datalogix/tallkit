@props([
    'size' => null,
])
{{-- A size makes it a square; without one it takes the width of its container, as a block of content. --}}
<tk:skeleton :attributes="$attributes->classes(TALLKit::hasContent($size) ? TALLKit::widthHeight(size: $size, mode: 'large') : TALLKit::height(mode: 'large'))">
    {{ $slot }}
</tk:skeleton>
