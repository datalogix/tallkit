@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'scale' => null,
    'weight' => null,
    'variant' => null,
    'color' => null,
])
<tk:element.wrapper
    kind="text"
    as="p"
    :attributes="$attributes->withElementProps(get_defined_vars())->classes(
        TALLKit::fontSize(size: $size, mode: $scale, weight: $weight),
        TALLKit::iconSize(size: $size, mode: $scale),
        TALLKit::text(color: $color) ?? match ($variant) {
            'accent' => 'text-[var(--color-accent-content)]',
            'strong' => TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:'),
            'subtle' => TALLKit::neutralText(variant: 'subtle', prefix: '[:where(&)]:'),
            'none' => '',
            default => TALLKit::neutralText(prefix: '[:where(&)]:'),
        }
    )"
>
    {{ $slot }}
</tk:element.wrapper>
