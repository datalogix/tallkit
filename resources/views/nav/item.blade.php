@aware(['list', 'size', 'variant', 'color', 'indicator'])
@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'variant' => null,
    'color' => null,
    'square' => null,
    'label' => null,
])
@php
    $list = (bool) $list;
    // color="accent" is the accent variant (variant="accent" stays as its alias); another palette colors the current item.
    $variant = $variant ?: ($color === 'accent' ? 'accent' : null);
    $color = $variant !== 'accent' && TALLKit::isColor($color) ? $color : null;
    $square ??= ! TALLKit::hasContent($slot, $label);
@endphp
<tk:element
    kind="nav-item"
    :$label
    :icon:size="TALLKit::adjustSize(size: $size)"
    :icon:class="$square ? '' : 'me-1.5'"
    icon-dot:class="me-1"
    :icon-trailing:size="TALLKit::adjustSize(size: $size)"
    :icon-trailing:class="$square ? '' : 'ms-1.5'"
    :badge:size="TALLKit::adjustSize(size: $size)"
    :badge:class="$square ? '' : 'ms-2'"
    :content:class="TALLKit::classes(
        'flex-1 leading-none whitespace-nowrap justify-start text-start',
        TALLKit::fontSize(size: $size, weight: true)
    )"
    :attributes="$attributes->withElementProps(get_defined_vars())->except('kind')
        ->classes([
            TALLKit::padding(size: $size),
            TALLKit::roundedSize(size: $size),
            '
                relative
                [&[disabled]]:opacity-disabled
                [&[disabled]]:cursor-default [&[disabled]]:pointer-events-none
            ',
            TALLKit::neutralText(variant: 'strong', prefix: '[&:is(a,button)]:hover:'),
            TALLKit::neutralBackground(prefix: '[&:is(a,button)]:hover:') => $indicator && $indicator !== 'bg',
            // Fainter than the current item's background, which is also a background in these modes.
            '
                [&:is(a,button):not([data-current])]:hover:bg-zinc-800/5
                dark:[&:is(a,button):not([data-current])]:hover:bg-white/5
            ' => ! $indicator || $indicator === 'bg',
            // In a frame, in its text color (as tk:nav.indicator).
            '[.tallkit-frame_&:is(a,button):not([data-current])]:hover:bg-current/10',
            match ($list) {
                true => 'w-full justify-start',
                default => '',
            },
            match (true) {
                $variant === 'accent' => '
                    data-current:text-[var(--color-accent-content)]
                    hover:data-current:text-[var(--color-accent-content)]
                    hover:data-current:bg-[color-mix(in_oklab,_var(--color-accent-content),_transparent_90%)]
                ',
                $color !== null => 'tallkit-color-'.$color.' data-current:text-(--tallkit-text) hover:data-current:bg-(--tallkit-soft)',
                default => TALLKit::neutralText(variant: 'strong', prefix: 'data-current:'),
            },
        ])
        ->when(
            $indicator === false,
            fn ($c) => $c->classes(
                match (true) {
                    $variant === 'accent' => 'data-current:bg-[color-mix(in_oklab,_var(--color-accent-content),_transparent_90%)]',
                    $color !== null => 'data-current:bg-(--tallkit-soft)',
                    default => TALLKit::neutralBackground(prefix: 'data-current:'),
                },
                '[.tallkit-frame_&]:data-current:bg-current/20',
            )
        )
    "
>
    {{ $slot }}
</tk:element>
