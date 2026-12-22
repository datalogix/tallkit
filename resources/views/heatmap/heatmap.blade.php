@props([
    'values' => null,
    'start' => null,
    'end' => null,
    'levels' => 4,
    'color' => null,
    'legend' => true,
    'days' => true,
    'href' => null,
    'action' => null,
    'navigate' => null,
    'size' => null,
])
@php
    // Counts by day: a date the app reads (Carbon::parse) => a number. Several entries on one day add up.
    // A key that isn't a date (a list's 0, 1, 2... or a typo) is left out instead of failing the page.
    $counts = collect($values)->reduce(function (array $counts, $count, $date) {
        $day = is_int($date) ? null : TALLKit::parseDate($date)?->toDateString();

        if ($day !== null) {
            $counts[$day] = ($counts[$day] ?? 0) + (float) $count;
        }

        return $counts;
    }, []);
    $dates = array_keys($counts);
    sort($dates);
    $locale = app()->getLocale();
    // Without start and end, the whole months the values fall in (this month when there are none).
    // A start or an end that isn't a date counts as left out.
    $start = TALLKit::parseDate($start)?->startOfDay() ?? \Illuminate\Support\Carbon::parse($dates[0] ?? now())->startOfMonth();
    $end = TALLKit::parseDate($end)?->startOfDay() ?? \Illuminate\Support\Carbon::parse(end($dates) ?: now())->endOfMonth()->startOfDay();

    // Given the other way round, the range still runs from the earlier day to the later one.
    if ($start->gt($end)) {
        [$start, $end] = [$end, $start];
    }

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
    // What each color of the legend stands for: level k holds the counts above (k - 1) / levels of the peak, up to
    // k / levels of it. Whole counts give whole bounds ("4–6"); a level no whole count reaches has none.
    $wholeCounts = collect($counts)->every(fn ($count) => floor($count) == $count);
    $legendTitles = [0 => TALLKit::formatNumber(0, 0)];
    foreach (range(1, $levels) as $step) {
        [$low, $high] = [($step - 1) * $max / $levels, $step * $max / $levels];
        [$from, $to] = $wholeCounts ? [floor($low) + 1, floor($high)] : [$low, $high];
        $legendTitles[$step] = match (true) {
            $max <= 0 || $from > $to => null,
            $from == $to => TALLKit::formatNumber($to, $wholeCounts ? 0 : 1),
            default => TALLKit::formatNumber($from, $wholeCounts ? 0 : 1).'–'.TALLKit::formatNumber($to, $wholeCounts ? 0 : 1),
        };
    }
    // A day can be a link (href, with :date in it) or a button that calls a Livewire method with the date (action).
    $interactive = filled($href) || filled($action);
    $dayAttributes = $interactive
        ? (string) $attributes->prefixed('day:')->classes(
            '
                flex size-full items-center justify-center rounded-[inherit]
                focus-visible:tallkit-focus-outline
                hover:ring-2 hover:ring-inset hover:ring-black/20 dark:hover:ring-white/30
            ',
            filled($href) ? null : 'cursor-pointer',
        )
        : null;
    $dateKey = TALLKit::dataKey('heatmap-date');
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
        ->whereDoesntStartWith(['month:', 'caption:', 'weekday:', 'cell:', 'day:', 'legend:'])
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
                        {{-- A week with no day in the range (before start or after end) takes no row. --}}
                        @continue($monthKey.'-'.str_pad((string) max($week), 2, '0', STR_PAD_LEFT) < $startDay || $monthKey.'-'.str_pad((string) min(array_filter($week)), 2, '0', STR_PAD_LEFT) > $endDay)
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
                                        @php
                                            $content = ($days ? '<span aria-hidden="true">'.$day.'</span>' : '').'<span class="sr-only">'.e($label).'</span>';
                                        @endphp
                                        @if (filled($href))
                                            <a
                                                {!! $dayAttributes !!}
                                                href="{{ str_replace(':date', $dayKey, $href) }}"
                                                {{ $dateKey }}="{{ $dayKey }}"
                                                @if ($navigate !== false && ($navigate === true || $attributes->get('day:target') !== '_blank'))
                                                    wire:navigate
                                                @endif
                                            >{!! $content !!}</a>
                                        @elseif ($interactive)
                                            <button
                                                {!! $dayAttributes !!}
                                                type="button"
                                                wire:click="{{ $action }}('{{ $dayKey }}')"
                                                {{ $dateKey }}="{{ $dayKey }}"
                                            >
                                                {!! $content !!}
                                            </button>
                                        @else
                                            {!! $content !!}
                                        @endif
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
            @foreach ($levelClasses as $step => $class)
                <span
                    class="size-3 rounded-sm {{ $class }}"
                    @if ($legendTitles[$step] !== null)
                        title="{{ $legendTitles[$step] }}"
                    @endif
                ></span>
            @endforeach
            {{ __('More') }}
        </div>
    @endif
</div>
