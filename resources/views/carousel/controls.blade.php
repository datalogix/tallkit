@props([
    'name' => null,
    'arrows' => null,
    'indicators' => null,
    'position' => null,
    'color' => null,
])
<div
    x-data="carouselControls({{ Js::from(['name' => $name]) }})"
    {{
        $attributes
            ->withDataKey('carousel-controls')
            ->whereDoesntStartWith(['arrows:', 'prev:', 'next:', 'indicators:'])
            ->classes('flex flex-col items-center gap-2')
    }}
>
    @if ($arrows !== false)
        <tk:carousel.arrows
            :attributes="$attributes->prefixed('arrows:')"
            :$position
        />
    @endif

    @if ($indicators !== false)
        <tk:carousel.indicators
            :attributes="$attributes->prefixed('indicators:')"
            :$color
            :variant="$indicators === 'counter' ? 'counter' : null"
        />
    @endif
</div>
