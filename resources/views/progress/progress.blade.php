@props([
    'value' => null,
    'variable' => null,
    'size' => null,
    'variant' => null,
    'color' => null,
    'position' => null,
    'label' => null,
    'title' => null,
    'valueText' => null,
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
    $hasTitle = ! $overlay && TALLKit::hasContent($title);
    $hasValueText = TALLKit::hasContent($valueText);
    $titleId = $hasTitle ? ($attributes->get('title:id') ?? TALLKit::stableId('progress-title')) : null;
    $valueInRow = $hasTitle && $position === null;
    $position = $valueInRow ? 'none' : $position;
    $layout = [
        'flex items-center',
        TALLKit::gap(size: $size),
        match ($position) {
            'top' => 'flex-col-reverse',
            'left' => 'flex-row-reverse',
            'right' => 'flex-row',
            default => 'flex-col',
        },
    ];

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
            $hasTitle && ! $valueInRow ? ['flex flex-col', TALLKit::gap(size: $size)] : $layout,
            match ($overlay) {
                'top' => 'absolute inset-x-0 top-0 z-10 pointer-events-none',
                'bottom' => 'absolute inset-x-0 bottom-0 z-10 pointer-events-none',
                'fill' => 'absolute inset-0 pointer-events-none',
                default => null,
            },
        )
}}>
    @if ($hasTitle)
        <div {{ $attributes->prefixed('row:')->withDataKey('progress-row')->classes('flex w-full min-w-0 items-baseline justify-between', TALLKit::gap(size: $size)) }}>
            <tk:text
                :attributes="$attributes->prefixed('title:')->withDataKey('progress-title')->merge(['id' => $titleId])->classes('min-w-0 truncate')"
                :$size
                :label="$title"
            />
            @if ($valueInRow)
                <tk:text
                    :attributes="$attributes->prefixed('percent:')->withDataKey('progress-percent')->classes('shrink-0 whitespace-nowrap')"
                    :$size
                    :label="$hasValueText ? $valueText : round($percent).'%'"
                    :x-text="$variable && ! $hasValueText ? 'Math.round('.$displayValue.') + \'%\'' : null"
                />
            @endif
        </div>
        @unless ($valueInRow)
            <div class="{{ TALLKit::classes($layout) }}">
        @endunless
    @endif
    <div
        @unless ($decorative)
            role="progressbar"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-valuenow="{{ (int) round($percent) }}"
            @if ($variable)
                x-bind:aria-valuenow="Math.round({{ $displayValue }})"
            @endif
            @if ($hasValueText)
                aria-valuetext="{{ $valueText }}"
            @endif
            @if ($titleId && $label === null)
                aria-labelledby="{{ $titleId }}"
            @endif
        @endunless
        {{
            $attributes
                ->whereDoesntStartWith(['container:', 'bar:', 'percent:', 'row:', 'title:'])
                ->classes([
                    '
                        w-full overflow-hidden
                        pointer-events-none
                    ',
                    'rounded-full' => ! $square,
                    'bg-zinc-200 dark:bg-white/10' => ! $overlay,
                    'h-full' => $overlay === 'fill',
                    TALLKit::sizeScaleClass(size: $size, name: 'h', values: ['px', '0.5', '1', '1.5', '2', '2.5', '3']) => $overlay !== 'fill',
                ])
                ->when(! $decorative && ! ($titleId && $label === null), fn ($attrs) => $attrs->ariaLabel($label, default: 'Progress'))
        }}
    >
        <div
            {{
                $attributes->prefixed('bar:')
                    ->withDataKey('progress-bar')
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
            :attributes="$attributes->prefixed('percent:')->withDataKey('progress-percent')->classes('shrink-0 whitespace-nowrap')"
            :$size
            :label="$hasValueText ? $valueText : round($percent).'%'"
            :x-text="$variable && ! $hasValueText ? 'Math.round('.$displayValue.') + \'%\'' : null"
        />
    @endif
    @if ($hasTitle && ! $valueInRow)
</div>
@endif
</div>
