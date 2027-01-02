@aware(['size', 'variant'])
@props([
    'size' => null,
    'variant' => null,
    'color' => null,
    'value' => null,
    'href' => null,
    'prepend' => null,
    'append' => null,
    'actions' => null,
    'icon' => null,
    'title' => null,
    'description' => null,
    'trend' => null,
    'trendInverse' => null,
    'sparkline' => null,
])
@php
    $trendSign = match (true) {
        is_numeric($trend) => $trend <=> 0,
        is_string($trend) && Str::startsWith(trim($trend), ['-', '−']) => -1,
        is_string($trend) && Str::startsWith(trim($trend), '+') => 1,
        default => 0,
    };

    // A leading signed number is isolated as left-to-right, or RTL pages show "-3%" as "3%-".
    $trendNumber = (is_string($trend) || is_numeric($trend)) && preg_match('/^\s*([+\-−]?[\d.,]*\d%?)(.*)$/su', (string) $trend, $trendParts) ? $trendParts : null;
@endphp
{{-- A neutral solid tile sets its own focus ring: the frame's default reads --tallkit-on-solid, which a colored or inverse ancestor sets. --}}
<tk:element
    kind="status"
    as="div"
    :$href
    :attributes="$attributes->prefixed('container:')->except('kind')
        ->classes(
            '
                justify-center
                text-center

                transition
                duration-300
                [print-color-adjust:exact]
            ',
            TALLKit::roundedSize(size: $size, mode: 'large'),
            TALLKit::padding(size: $size, mode: 'largest'),
            match ($variant) {
                'card' => TALLKit::cardClasses().' [&:is(a)]:hover:border-zinc-300 dark:[&:is(a)]:hover:border-white/20',
                'outline' => TALLKit::isColor($color)
                    ? 'tallkit-color-'.$color.' border border-(--tallkit-border) [&:is(a)]:hover:bg-(--tallkit-soft)'
                    : 'border border-zinc-200 dark:border-white/10 [&:is(a)]:hover:bg-zinc-800/5 dark:[&:is(a)]:hover:bg-white/5',
                'ghost' => TALLKit::isColor($color)
                    ? 'tallkit-color-'.$color.' [&:is(a)]:hover:bg-(--tallkit-soft)'
                    : '[&:is(a)]:hover:bg-zinc-800/5 dark:[&:is(a)]:hover:bg-white/10',
                'solid' => TALLKit::isColor($color)
                    ? 'tallkit-frame tallkit-color-'.$color.' bg-(--tallkit-solid) text-(--tallkit-on-solid) [&:is(a)]:hover:bg-(--tallkit-solid-hover)'
                    : '
                        tallkit-frame
                        bg-zinc-800 text-white [&:is(a)]:hover:bg-zinc-700 [--tallkit-frame-ring:var(--color-white)]
                        dark:bg-zinc-100 dark:text-zinc-900 dark:[&:is(a)]:hover:bg-zinc-200 dark:[--tallkit-frame-ring:var(--color-zinc-900)]
                    ',
                // The tinted tile takes zinc-500 (and dark zinc-400) text under 4.5:1.
                default => $color === 'inverse' ? TALLKit::inverseSurface() : (TALLKit::mutedBackground(color: $color) ?? 'bg-zinc-400/20 dark:bg-zinc-400/40 [&:is(a)]:hover:bg-zinc-400/30 dark:[&:is(a)]:hover:bg-zinc-400/50').' [--tallkit-subtle:var(--color-zinc-600)] [--tallkit-subtle-dark:var(--color-zinc-300)]',
            },
        )
    "
>
    <tk:content
        :attributes="$attributes->withProps(get_defined_vars(), ['icon' => null, 'title' => null, 'description' => null])->whereDoesntStartWith(['container:', 'value:', 'trend:', 'sparkline:'])->classes('flex-col justify-center items-center [&_[data-tallkit-heading]]:mx-auto [&_[data-tallkit-heading]]:justify-center [&_[data-tallkit-heading]]:text-center')"
        :$size
        :$append
        :$actions
    >
        <x-slot:prepend>
            {{ $prepend }}

            <tk:heading
                :attributes="$attributes->prefixed('value:')
                    ->classes(
                        'block w-full',
                        match ($size) {
                            'xs' => 'text-lg',
                            'sm' => 'text-xl',
                            default => 'text-2xl',
                            'lg' => 'text-3xl',
                            'xl' => 'text-4xl',
                            '2xl' => 'text-5xl',
                            '3xl' => 'text-6xl',
                        }
                    )
                "
                :color="$variant === 'solid' ? null : $color"
                :label="$value"
            />

            @if (TALLKit::hasContent($trend))
                {{-- A shade deeper than the palette's text: its 700 and 400 fall under 4.5:1 on the tinted tiles. --}}
                <tk:text
                    :attributes="$attributes->prefixed('trend:')
                        ->withDataKey('status-trend')
                        ->classes('justify-center', $trendSign === 0 ? null : '[--tallkit-text:var(--tallkit-800)] dark:[--tallkit-text:var(--tallkit-200)]')"
                    :icon="match ($trendSign) { 1 => 'mdi:trending-up', -1 => 'mdi:trending-down', default => null }"
                    :color="$trendSign === 0 ? null : (($trendSign > 0) !== (bool) $trendInverse ? 'green' : 'red')"
                    :label="$trendNumber === null && is_string($trend) ? $trend : null"
                    :$size
                    weight
                >
                    @if ($trendNumber !== null)
                        <bdi dir="ltr">{{ $trendNumber[1] }}</bdi>
                        {{ $trendNumber[2] }}
                    @elseif (! is_string($trend))
                        {{ $trend }}
                    @endif
                </tk:text>
            @endif

            @if ($sparkline)
                <tk:sparkline
                    :attributes="$attributes->prefixed('sparkline:')->classes('mx-auto mt-1 w-32 max-w-full')"
                    :values="$sparkline"
                    :color="$variant === 'solid' ? null : $color"
                    :$size
                />
            @endif
        </x-slot:prepend>

        {{ $slot }}
    </tk:content>
</tk:element>
