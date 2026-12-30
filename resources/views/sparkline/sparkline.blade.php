@props([
    'values' => null,
    'color' => null,
    'area' => null,
    'min' => null,
    'max' => null,
    'size' => null,
    'label' => null,
])
@php
    // Values that aren't finite numbers (NAN, INF) are left out instead of failing the page.
    $finite = fn ($value) => is_numeric($value) && is_finite((float) $value);
    $points = collect($values)->filter($finite)->map(fn ($value) => (float) $value)->values()->all();
    $count = count($points);
    $low = $finite($min) ? (float) $min : min($points ?: [0]);
    $high = $finite($max) ? (float) $max : max($points ?: [0]);
    [$width, $height, $pad] = [100, 32, 2];
    $y = fn ($value) => round($high > $low ? $pad + (1 - (min(max($value, $low), $high) - $low) / ($high - $low)) * ($height - 2 * $pad) : $height / 2, 2);
    // A single value draws a flat line across, as a series that didn't change.
    $coordinates = $count === 1
        ? [[0, $y($points[0])], [$width, $y($points[0])]]
        : array_map(fn ($value, $index) => [round($index / max($count - 1, 1) * $width, 2), $y($value)], $points, array_keys($points));
    $line = implode(' ', array_map(fn ($point) => $point[0].','.$point[1], $coordinates));
    $summary = $label === false || $count === 0
        ? null
        : (TALLKit::hasContent($label) ? TALLKit::plainText($label) : __('Trend: from :first to :last', [
            'first' => TALLKit::formatNumber($points[0], 2),
            'last' => TALLKit::formatNumber($points[$count - 1], 2),
        ]));
@endphp
@if ($count > 0)
    <svg {{
        $attributes->withDataKey('sparkline')
            ->merge([
                'viewBox' => "0 0 {$width} {$height}",
                'preserveAspectRatio' => 'none',
                'fill' => 'none',
                'stroke' => 'currentColor',
                'stroke-width' => 2,
                'stroke-linecap' => 'round',
                'stroke-linejoin' => 'round',
                'role' => $summary === null ? null : 'img',
                'aria-label' => $summary,
                'aria-hidden' => $summary === null ? 'true' : null,
                'focusable' => 'false',
            ])
            ->classes(
                'block w-full shrink-0 overflow-visible',
                TALLKit::text(color: $color),
                match ($size) {
                    'xs' => 'h-4',
                    'sm' => 'h-6',
                    default => 'h-8',
                    'lg' => 'h-10',
                    'xl' => 'h-12',
                    '2xl' => 'h-14',
                    '3xl' => 'h-16',
                },
            )
    }}>
        @if (TALLKit::isAttributeEnabled($area))
            <polygon
                points="0,{{ $height }} {{ $line }} {{ $width }},{{ $height }}"
                fill="currentColor"
                fill-opacity="0.15"
                stroke="none"
            />
        @endif

        <polyline
            points="{{ $line }}"
            vector-effect="non-scaling-stroke"
        />
    </svg>
@endif
