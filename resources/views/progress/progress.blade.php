@props([
    'value' => null,
    'variable' => null,
    'size' => null,
    'variant' => null,
    'color' => null,
    'position' => null,
    'label' => null,
    'square' => null,
    'overlay' => null,
    'thresholds' => null,
])
@php
    $displayValue = "Math.max(0, Math.min(100, Number({$variable}) || 0))";
    $percent = max(0, min(100, (float) $value));
    $overlay = in_array($overlay, ['top', 'bottom', 'fill'], true) ? $overlay : null;

    if ($overlay) {
        $square ??= true;
        $position = 'none';
        $label ??= false;
    }

    $decorative = $label === false;

    $barColor = match ($variant) {
        'accent' => 'bg-[var(--color-accent)]',
        default => TALLKit::background(color: $color) ?? 'bg-zinc-800/95 dark:bg-white/95',
    };
    $stops = collect($thresholds)->sortKeysDesc()->map(fn ($stop, $limit) => [(float) $limit, TALLKit::background(color: $stop) ?? $barColor])->values();
@endphp
<div {{
    $attributes->prefixed('container:')
        ->when($decorative, fn ($attrs) => $attrs->merge(['aria-hidden' => 'true']))
        ->classes(
            'flex items-center',
            TALLKit::gap(size: $size),
            match ($position) {
                'top' => 'flex-col-reverse',
                'left' => 'flex-row-reverse',
                'right' => 'flex-row',
                default => 'flex-col',
            },
            match ($overlay) {
                'top' => 'absolute inset-x-0 top-0 z-10 pointer-events-none',
                'bottom' => 'absolute inset-x-0 bottom-0 z-10 pointer-events-none',
                'fill' => 'absolute inset-0 pointer-events-none',
                default => null,
            },
        )
}}>
    <div
        @unless ($decorative)
            role="progressbar"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-valuenow="{{ (int) round($percent) }}"
            @if ($variable)
                x-bind:aria-valuenow="Math.round({{ $displayValue }})"
            @endif
        @endunless
        {{
            $attributes
                ->whereDoesntStartWith(['container:', 'bar:', 'percent:'])
                ->classes([
                    '
                        w-full overflow-hidden
                        pointer-events-none
                    ',
                    'rounded-full' => ! $square,
                    'bg-zinc-200 dark:bg-white/10' => ! $overlay,
                    'h-full' => $overlay === 'fill',
                    TALLKit::generateClassBySize(size: $size, name: 'h', values: ['px', '0.5', '1', '1.5', '2', '2.5', '3']) => $overlay !== 'fill',
                ])
                ->merge(['aria-label' => $decorative ? null : TALLKit::translate($label ?? 'Progress')])
        }}
    >
        <div
            {{
                $attributes->prefixed('bar:')
                    ->dataKey('progress-bar')
                    ->when($variable, fn ($attrs) => $attrs->merge(['x-data' => 'progress', 'x-effect' => "paint({$variable})"]))
                    ->when($variable && $stops->isNotEmpty(), fn ($attrs) => $attrs->merge([
                        'x-bind:class' => '('.Js::from($stops).'.find(([limit]) => (Number('.$variable.') || 0) >= limit) || [0, '.Js::from($barColor).'])[1]',
                    ]))
                    ->unless($variable, fn ($attrs) => $attrs->style('width: '.$percent.'%'))
                    ->classes([
                        'w-0 h-full transition-[width] ease-linear motion-reduce:transition-none',
                        'rounded-full' => ! $square,
                        $variable && $stops->isNotEmpty() ? null : (($stops->first(fn ($stop) => (float) $value >= $stop[0]) ?? [0, $barColor])[1]),
                    ])
            }}
        ></div>
    </div>

    @if ($position !== 'none')
        <tk:text
            :attributes="$attributes->prefixed('percent:')->dataKey('progress-percent')->classes('shrink-0 whitespace-nowrap')"
            :$size
            :label="round($percent).'%'"
            :x-text="$variable ? 'Math.round('.$displayValue.') + \'%\'' : null"
        />
    @endif
</div>
