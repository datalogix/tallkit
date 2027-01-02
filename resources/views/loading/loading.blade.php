@props([
    'variant' => null,
    'size' => null,
    'label' => null,
    'announce' => null,
])
<span
    {{
        $attributes
            ->withDataKey('loading', in_array($variant, ['infinity', 'bar', 'dots', 'ring', 'ball'], true) ? $variant : true)
            ->classes(
                TALLKit::widthHeight(size: $size),
                '
                    pointer-events-none inline-block aspect-square align-middle
                    mask-size-[100%] mask-no-repeat mask-center
                    [mask-image:var(--tallkit-loading-mask)] motion-reduce:[mask-image:var(--tallkit-loading-still)]
                    bg-current motion-reduce:animate-pulse
                ',
            )
            ->ariaLabel($label, default: 'Loading...')
            ->merge([
                ...$announce !== false ? ['role' => 'status', 'aria-live' => 'polite'] : ['role' => 'img'],
            ])
    }}
></span>
