@props([
    'values' => null,
    'start' => null,
    'end' => null,
    'levels' => 4,
    'color' => null,
    'legend' => true,
    'days' => true,
    'size' => null,
])
@php
    // Counts by day: a date the app reads (Carbon::parse) => a number. Several entries on one day add up.
    $counts = collect($values)->reduce(function (array $counts, $count, $date) {
        $day = \Illuminate\Support\Carbon::parse($date)->toDateString();
        $counts[$day] = ($counts[$day] ?? 0) + (float) $count;

        return $counts;
    }, []);
    $dates = array_keys($counts);
    sort($dates);
    $locale = app()->getLocale();
    // Without start and end, the whole months the values fall in (this month when there are none).
    $start = filled($start) ? \Illuminate\Support\Carbon::parse($start)->startOfDay() : \Illuminate\Support\Carbon::parse($dates[0] ?? now())->startOfMonth();
    $end = filled($end) ? \Illuminate\Support\Carbon::parse($end)->startOfDay() : \Illuminate\Support\Carbon::parse(end($dates) ?: now())->endOfMonth()->startOfDay();
    // The peak of the days shown: a value outside the range would leave every day shown at the lightest level.
    [$startDay, $endDay] = [$start->toDateString(), $end->toDateString()];
    $max = max([0, ...array_values(array_filter($counts, fn ($day) => $day >= $startDay && $day <= $endDay, ARRAY_FILTER_USE_KEY))]);
    $levels = min(max((int) $levels, 1), 5);
    $firstDay = TALLKit::localeFirstDayOfWeek($locale);
    // A palette from the color list, or the accent for any other value.
    $accent = ! TALLKit::isColor($color);

    // The levels are steps of opacity of one color, so any palette works. Written out whole for Tailwind to find them.
    $steps = [
        20 => ['bg-(--tallkit-fill)/20', 'bg-accent/20'],
        25 => ['bg-(--tallkit-fill)/25', 'bg-accent/25'],
        35 => ['bg-(--tallkit-fill)/35', 'bg-accent/35'],
        40 => ['bg-(--tallkit-fill)/40', 'bg-accent/40'],
        50 => ['bg-(--tallkit-fill)/50', 'bg-accent/50'],
        60 => ['bg-(--tallkit-fill)/60 text-(--tallkit-on-fill)', 'bg-accent/60 text-accent-foreground'],
        65 => ['bg-(--tallkit-fill)/65 text-(--tallkit-on-fill)', 'bg-accent/65 text-accent-foreground'],
        75 => ['bg-(--tallkit-fill)/75 text-(--tallkit-on-fill)', 'bg-accent/75 text-accent-foreground'],
        80 => ['bg-(--tallkit-fill)/80 text-(--tallkit-on-fill)', 'bg-accent/80 text-accent-foreground'],
        100 => ['bg-(--tallkit-fill) text-(--tallkit-on-fill)', 'bg-accent text-accent-foreground'],
    ];
    $opacities = [1 => [100], 2 => [50, 100], 3 => [35, 65, 100], 4 => [25, 50, 75, 100], 5 => [20, 40, 60, 80, 100]][$levels];
    $levelClasses = ['bg-zinc-100 dark:bg-white/10', ...array_map(fn ($opacity) => $steps[$opacity][$accent ? 1 : 0], $opacities)];
    $level = fn ($count) => $count > 0 && $max > 0 ? max(1, (int) ceil($count / $max * $levels)) : 0;
    $cellSize = TALLKit::generateClassBySize(size: $size, name: 'size', values: ['6', '7', '9', '10', '12', '14', '16']);
    $weekdays = collect(range(0, 6))->map(fn ($index) => now()->locale($locale)->startOfWeek($firstDay)->addDays($index));
    // Built once, not per day: the attributes of a cell at each level, and of a header.
    $cellAttributes = array_map(fn ($class) => (string) $attributes->prefixed('cell:')->classes('rounded tabular-nums', $cellSize, $class), $levelClasses);
    $weekdayAttributes = (string) $attributes->prefixed('weekday:')->classes('font-normal text-zinc-500 dark:text-zinc-400');
    // The long date of each cell ("December 4, 2026"), from one ICU formatter for the whole calendar: a Carbon and
    // isoFormat('LL') per cell were most of the render. It reads a UTC timestamp of the day, so in UTC.
    $dateFormatter = TALLKit::hasIntl() ? new \IntlDateFormatter($locale, \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, 'UTC') : null;
    // Most days share a count (0 above all): each one is formatted once.
    $numbers = [];
@endphp
<div {{
    $attributes
        ->dataKey('heatmap')
        ->whereDoesntStartWith(['month:', 'caption:', 'weekday:', 'cell:', 'legend:'])
        ->classes($accent ? null : 'tallkit-color-'.$color, TALLKit::fontSize(size: $size, mode: 'small'))
}}>
    <div class="flex flex-wrap items-start gap-x-8 gap-y-6">
        @for ($month = $start->copy()->startOfMonth(); $month->lte($end); $month->addMonth())
            @php
                $month->locale($locale);
                $offset = ($month->dayOfWeek - $firstDay + 7) % 7;
                $cells = [...array_fill(0, $offset, null), ...range(1, $month->daysInMonth)];
                $monthKey = $month->format('Y-m');
            @endphp
            <table
                {{ $attributes->prefixed('month:')->classes('border-separate border-spacing-1 text-center') }}
                wire:key="{{ TALLKit::generateId(prefix: 'heatmap-month', name: $month->format('Y-m')) }}"
            >
                <caption {{ $attributes->prefixed('caption:')->classes('mb-1 text-start font-medium text-zinc-800 dark:text-white') }}>
                    {{ Str::ucfirst($month->isoFormat('MMMM YYYY')) }}
                </caption>
                <thead>
                    <tr>
                        @foreach ($weekdays as $weekday)
                            <th
                                {!! $weekdayAttributes !!}
                                scope="col"
                            >
                                <abbr
                                    title="{{ $weekday->isoFormat('dddd') }}"
                                    class="no-underline"
                                >{{ $weekday->isoFormat('dd') }}</abbr>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (array_chunk($cells, 7) as $week)
                        <tr>
                            @foreach (array_pad($week, 7, null) as $day)
                                @php
                                    $dayKey = $day ? $monthKey.'-'.str_pad((string) $day, 2, '0', STR_PAD_LEFT) : null;
                                    $inRange = $dayKey && $dayKey >= $startDay && $dayKey <= $endDay;
                                    $count = $inRange ? $counts[$dayKey] ?? 0 : null;
                                    $label = $inRange
                                        ? ($dateFormatter?->format(gmmktime(0, 0, 0, $month->month, $day, $month->year)) ?: $month->copy()->day($day)->isoFormat('LL')).': '.($numbers[(string) $count] ??= TALLKit::formatNumber($count, floor($count) == $count ? 0 : 1))
                                        : null;
                                @endphp
                                @if ($inRange)
                                    <td
                                        {!! $cellAttributes[$level($count)] !!}
                                        title="{{ $label }}"
                                    >
                                        @if ($days)
                                            <span aria-hidden="true">{{ $day }}</span>
                                        @endif
                                        <span class="sr-only">{{ $label }}</span>
                                    </td>
                                @else
                                    <td class="{{ $cellSize }}"></td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endfor
    </div>

    @if ($legend)
        <div
            {{ $attributes->prefixed('legend:')->classes('mt-3 flex items-center gap-1 text-zinc-500 dark:text-zinc-400') }}
            aria-hidden="true"
        >
            {{ __('Less') }}
            @foreach ($levelClasses as $class)
                <span class="size-3 rounded-sm {{ $class }}"></span>
            @endforeach
            {{ __('More') }}
        </div>
    @endif
</div>
