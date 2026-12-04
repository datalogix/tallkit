@props([
    ...TALLKit::elementProps(),
    'label' => null,
    'value' => null,
    'size' => null,
])
<tk:text
    :attributes="$attributes->withElementProps(get_defined_vars())
        ->dataKey('slider-tick')
        ->classes(
            '
                flex items-center justify-center pointer-events-none
                in-data-positioned:[grid-area:1/1] in-data-positioned:justify-self-start in-data-positioned:w-max
                in-data-positioned:ms-(--tallkit-tick-percent) in-data-positioned:-translate-x-(--tallkit-tick-percent)
                rtl:in-data-positioned:translate-x-(--tallkit-tick-percent)
            ',
            TALLKit::generateClassBySize(size: $size, name: 'min-w', values: ['4', '4.5', '5', '5.5', '6', '7', '8']),
        )"
    :data-value="$value"
    :$label
    :$size
>
    @if ($slot->hasActualContent() || TALLKit::hasContent($label))
        {{ $slot }}
    @else
        <span class="h-1.5 w-px bg-black/25 dark:bg-white/25"></span>
    @endif
</tk:text>
