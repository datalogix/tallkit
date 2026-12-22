@aware(['variant', 'color'])
@props([
    'mode' => null,
    'variant' => null,
    'color' => null,
])
@php
    // As in tk:nav.item: color="accent" is the accent variant, another palette colors the indicator.
    $variant = $variant ?: ($color === 'accent' ? 'accent' : null);
    $color = $variant !== 'accent' && TALLKit::isColor($color) ? $color : null;
@endphp
<div
    wire:ignore.self
    x-data="navIndicator({{ Js::from(['mode' => $mode]) }})"
    {{
        $attributes
            ->classes(
                '
                    absolute top-0 left-0 pointer-events-none
                    duration-700 ease-in-out will-change-transform motion-reduce:transition-none
                    transition-[transform,width,height,border-radius,opacity,top,left]
                ',
                match ($mode) {
                    'bg' => 'rounded',
                    'line-left', 'line-right' => 'w-0.5',
                    'line-top', 'line-bottom' => 'h-0.5',
                    default => '',
                },
                // In a header, sidebar or aside frame, in its text color: the colors below barely show on its background.
                match ($mode) {
                    'bg' => '[.tallkit-frame_&]:bg-current/20',
                    default => '[.tallkit-frame_&]:bg-current',
                },
                match (true) {
                    $variant === 'accent' => match ($mode) {
                        'bg' => 'bg-[color-mix(in_oklab,_var(--color-accent-content),_transparent_90%)]',
                        default => 'bg-[var(--color-accent-content)]',
                    },
                    $color !== null => 'tallkit-color-'.$color.' '.match ($mode) {
                        'bg' => 'bg-(--tallkit-soft)',
                        default => 'bg-(--tallkit-text)',
                    },
                    default => match ($mode) {
                        'bg' => TALLKit::neutralBackground(),
                        default => 'bg-zinc-800 dark:bg-white',
                    },
                },
            )
    }}
></div>
