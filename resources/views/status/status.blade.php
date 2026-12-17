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
])
@php
    $trendSign = match (true) {
        is_numeric($trend) => $trend <=> 0,
        is_string($trend) && Str::startsWith(trim($trend), ['-', '−']) => -1,
        is_string($trend) && Str::startsWith(trim($trend), '+') => 1,
        default => 0,
    };
@endphp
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
            $variant === 'card'
                ? '
                    border border-zinc-200 dark:border-zinc-700
                    bg-white dark:bg-zinc-800
                    shadow-sm
                    [&:is(a)]:hover:border-zinc-300 dark:[&:is(a)]:hover:border-zinc-600
                '
                : TALLKit::mutedBackground(color: $color) ?? 'bg-zinc-400/20 dark:bg-zinc-400/40 [&:is(a)]:hover:bg-zinc-400/30 dark:[&:is(a)]:hover:bg-zinc-400/50',
        )
    "
>
    <tk:content
        :attributes="$attributes->withProps(get_defined_vars(), ['icon' => null, 'title' => null, 'description' => null])->whereDoesntStartWith(['container:', 'value:', 'trend:'])->classes('flex-col justify-center items-center [&_[data-tallkit-heading]]:mx-auto [&_[data-tallkit-heading]]:justify-center [&_[data-tallkit-heading]]:text-center')"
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
                :$color
                :label="$value"
            />

            @if (TALLKit::hasContent($trend))
                <tk:text
                    :attributes="$attributes->prefixed('trend:')->dataKey('status-trend')->classes('justify-center')"
                    :icon="match ($trendSign) { 1 => 'mdi:trending-up', -1 => 'mdi:trending-down', default => null }"
                    :color="$trendSign === 0 ? null : (($trendSign > 0) !== (bool) $trendInverse ? 'green' : 'red')"
                    :label="is_string($trend) || is_numeric($trend) ? (string) $trend : null"
                    :$size
                    weight
                >
                    @unless (is_string($trend) || is_numeric($trend))
                        {{ $trend }}
                    @endunless
                </tk:text>
            @endif
        </x-slot:prepend>

        {{ $slot }}
    </tk:content>
</tk:element>
