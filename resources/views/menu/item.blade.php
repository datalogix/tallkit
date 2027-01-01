@aware(['size'])
@props([
    ...TALLKit::elementProps(),
    'variant' => null,
    'size' => null,
    'keepOpen' => null,
])
@php
    $attributes = $variant === 'danger' ? TALLKit::withDangerConfirm($attributes) : $attributes;
@endphp
<tk:element
    kind="menu-item"
    role="menuitem"
    :icon:size="TALLKit::shiftSize(size: $size)"
    :icon-trailing:size="TALLKit::shiftSize(size: $size)"
    :icon-trailing:class="'text-zinc-500 dark:text-zinc-400 [[data-tallkit-icon]:hover_&]:text-current'"
    :badge:size="TALLKit::shiftSize(size: $size)"
    :content:class="TALLKit::classes(
        'block flex-1 min-w-0 truncate leading-none text-start',
        TALLKit::fontSize(size: $size, weight: true),
    )"
    :attributes="$attributes->withElementProps(get_defined_vars())->except('kind')->classes(
        '
            w-full focus:outline-hidden
            [[disabled]_&]:opacity-disabled [&[disabled]]:opacity-disabled

            [&[data-active]_[data-tallkit-icon]]:text-current
        ',
        TALLKit::neutralText(variant: 'subtle', prefix: '*:[data-tallkit-icon]:'),
        TALLKit::roundedSize(size: $size),
        TALLKit::paddingBlock(size: $size, mode: 'large'),
        TALLKit::paddingInline(size: $size, mode: 'largest'),
        match ($variant) {
            'danger' => TALLKit::classes(
                TALLKit::neutralText(),
                'tallkit-color-red data-active:text-(--tallkit-on-soft) data-active:bg-(--tallkit-soft)',
            ),
            default => TALLKit::classes(
                TALLKit::neutralText(),
                TALLKit::neutralText(variant: 'strong', prefix: 'data-active:'),
                'data-active:bg-zinc-100 dark:data-active:bg-white/10',
            ),
        },
    )"
    as="button"
    :data-keep-open="$keepOpen"
>
    <x-slot:icon-empty>
        <span class="[:is([data-tallkit-menu],[data-tallkit-menu]>[role=menu]):has(>[data-tallkit-menu-item-has-icon])_&]:block hidden w-5"></span>
    </x-slot:icon-empty>

    {{ $slot }}
</tk:element>
