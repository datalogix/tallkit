@props([
    'values' => null,
    'start' => null,
    'end' => null,
    'levels' => 4,
    'color' => null,
    'legend' => true,
    'days' => true,
    'variant' => null,
    'href' => null,
    'action' => null,
    'navigate' => null,
    'size' => null,
])
@php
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
    $locale = TALLKit::dateLocale();
    // A start or an end that isn't a date counts as left out.
    $start = TALLKit::parseDate($start)?->startOfDay() ?? \Illuminate\Support\Carbon::parse($dates[0] ?? now())->startOfMonth();
    $end = TALLKit::parseDate($end)?->startOfDay() ?? \Illuminate\Support\Carbon::parse(end($dates) ?: now())->endOfMonth()->startOfDay();

    if ($start->gt($end)) {
        [$start, $end] = [$end, $start];
    }

    // The peak of the days shown: a value outside the range would leave every day shown at the lightest level.
    [$startDay, $endDay] = [$start->toDateString(), $end->toDateString()];
    $max = max([0, ...array_values(array_filter($counts, fn ($day) => $day >= $startDay && $day <= $endDay, ARRAY_FILTER_USE_KEY))]);
    $levels = min(max((int) $levels, 1), 5);
    $firstDay = TALLKit::localeFirstDayOfWeek($locale);
    $accent = ! TALLKit::isColor($color);

    // The levels are steps of opacity of one color, so any palette works. Written out whole for Tailwind to find them.
    // The level's share of the color lets layout.css pick black or white text from the blended background.
    $steps = [
        20 => ['bg-(--tallkit-fill)/20 [--tallkit-heatmap-level:20%]', 'bg-accent/20 [--tallkit-heatmap-level:20%]'],
        25 => ['bg-(--tallkit-fill)/25 [--tallkit-heatmap-level:25%]', 'bg-accent/25 [--tallkit-heatmap-level:25%]'],
        35 => ['bg-(--tallkit-fill)/35 [--tallkit-heatmap-level:35%]', 'bg-accent/35 [--tallkit-heatmap-level:35%]'],
        40 => ['bg-(--tallkit-fill)/40 [--tallkit-heatmap-level:40%]', 'bg-accent/40 [--tallkit-heatmap-level:40%]'],
        50 => ['bg-(--tallkit-fill)/50 [--tallkit-heatmap-level:50%]', 'bg-accent/50 [--tallkit-heatmap-level:50%]'],
        60 => ['bg-(--tallkit-fill)/60 [--tallkit-heatmap-level:60%] [--tallkit-heatmap-fallback:var(--tallkit-on-fill)]', 'bg-accent/60 [--tallkit-heatmap-level:60%] [--tallkit-heatmap-fallback:var(--color-accent-foreground)]'],
        65 => ['bg-(--tallkit-fill)/65 [--tallkit-heatmap-level:65%] [--tallkit-heatmap-fallback:var(--tallkit-on-fill)]', 'bg-accent/65 [--tallkit-heatmap-level:65%] [--tallkit-heatmap-fallback:var(--color-accent-foreground)]'],
        75 => ['bg-(--tallkit-fill)/75 [--tallkit-heatmap-level:75%] [--tallkit-heatmap-fallback:var(--tallkit-on-fill)]', 'bg-accent/75 [--tallkit-heatmap-level:75%] [--tallkit-heatmap-fallback:var(--color-accent-foreground)]'],
        80 => ['bg-(--tallkit-fill)/80 [--tallkit-heatmap-level:80%] [--tallkit-heatmap-fallback:var(--tallkit-on-fill)]', 'bg-accent/80 [--tallkit-heatmap-level:80%] [--tallkit-heatmap-fallback:var(--color-accent-foreground)]'],
        100 => ['bg-(--tallkit-fill) [--tallkit-heatmap-level:100%] [--tallkit-heatmap-fallback:var(--tallkit-on-fill)]', 'bg-accent [--tallkit-heatmap-level:100%] [--tallkit-heatmap-fallback:var(--color-accent-foreground)]'],
    ];
    $opacities = [1 => [100], 2 => [50, 100], 3 => [35, 65, 100], 4 => [25, 50, 75, 100], 5 => [20, 40, 60, 80, 100]][$levels];
    $levelClasses = ['bg-zinc-100 dark:bg-white/10', ...array_map(fn ($opacity) => 'tallkit-heatmap-level '.$steps[$opacity][$accent ? 1 : 0], $opacities)];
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
    $weeks = $variant === 'weeks';
    $days = $days && ! $weeks;
    $cellSize = $weeks
        ? TALLKit::sizeScaleClass(size: $size, name: 'size', values: ['2.5', '3', '3.5', '4', '5', '6', '7'])
        : TALLKit::sizeScaleClass(size: $size, name: 'size', values: ['6', '7', '9', '10', '12', '14', '16']);
    $weekdays = collect(range(0, 6))->map(fn ($index) => now()->locale($locale)->startOfWeek($firstDay)->addDays($index));
    // Built once, not per day: the attributes of a cell at each level, and of a header.
    $cellAttributes = array_map(fn ($class) => (string) $attributes->prefixed('cell:')->classes($weeks ? 'rounded-sm' : 'rounded tabular-nums', $cellSize, $class), $levelClasses);
    $weekdayAttributes = (string) $attributes->prefixed('weekday:')->classes('font-normal text-zinc-500 dark:text-zinc-400', $weeks ? 'pe-1 text-start leading-none' : null);
    // The long date of each cell ("December 4, 2026"), from one ICU formatter for the whole calendar: a Carbon and
    // isoFormat('LL') per cell were most of the render. It reads a UTC timestamp of the day, so in UTC.
    $dateFormatter = TALLKit::longDateFormatter('UTC');
    // Most days share a count (0 above all): each one is formatted once.
    $numbers = [];
    $navigable = filled($href) && $navigate !== false && ($navigate === true || $attributes->get('day:target') !== '_blank');

    // The cell of a day, from the UTC timestamp of its midnight; a day outside the range is an empty cell.
    $cell = function (int $timestamp) use ($startDay, $endDay, $counts, $level, $cellAttributes, $cellSize, $dateFormatter, $locale, $days, $href, $action, $interactive, $dayAttributes, $dateKey, $navigable, &$numbers): string {
        $dayKey = gmdate('Y-m-d', $timestamp);

        if ($dayKey < $startDay || $dayKey > $endDay) {
            return '<td class="'.$cellSize.'"></td>';
        }

        $count = $counts[$dayKey] ?? 0;
        $date = $dateFormatter?->format($timestamp) ?: \Illuminate\Support\Carbon::createFromTimestampUTC($timestamp)->locale($locale)->isoFormat('LL');
        $label = e($date.': '.($numbers[(string) $count] ??= TALLKit::formatNumber($count, floor($count) == $count ? 0 : 1)));
        $content = ($days ? '<span aria-hidden="true">'.gmdate('j', $timestamp).'</span>' : '').'<span class="sr-only">'.$label.'</span>';

        if (filled($href)) {
            $content = '<a '.$dayAttributes.' href="'.e(str_replace(':date', $dayKey, $href)).'" '.$dateKey.'="'.$dayKey.'"'.($navigable ? ' wire:navigate' : '').'>'.$content.'</a>';
        } elseif ($interactive) {
            $content = '<button '.$dayAttributes.' type="button" wire:click="'.e($action)."('".$dayKey."')".'" '.$dateKey.'="'.$dayKey.'">'.$content.'</button>';
        }

        return '<td '.$cellAttributes[$level($count)].' title="'.$label.'">'.$content.'</td>';
    };
@endphp
<div {{
    $attributes
        ->withDataKey('heatmap')
        ->whereDoesntStartWith(['month:', 'caption:', 'weekday:', 'cell:', 'day:', 'legend:'])
        ->classes($accent ? null : 'tallkit-color-'.$color.' [--tallkit-heatmap-color:var(--tallkit-fill)]', TALLKit::fontSize(size: $size, mode: 'small'))
}}>
    @if ($weeks)
        @php
            // The weeks from the one holding start to the one holding end, as UTC midnights.
            $firstDayOfGrid = gmmktime(0, 0, 0, $start->month, $start->day - ($start->dayOfWeek - $firstDay + 7) % 7, $start->year);
            $weekCount = intdiv(intdiv(gmmktime(0, 0, 0, $end->month, $end->day, $end->year) - $firstDayOfGrid, 86400), 7) + 1;
            $startTimestamp = gmmktime(0, 0, 0, $start->month, $start->day, $start->year);
            // A month's name heads the weeks whose first day of the range falls in it: the first full week, as the
            // week it starts in is the month before's.
            $monthGroups = [];
            foreach (range(0, $weekCount - 1) as $week) {
                $month = gmdate('Y-m', max($firstDayOfGrid + $week * 7 * 86400, $startTimestamp));
                $last = array_key_last($monthGroups);
                $last !== null && $monthGroups[$last]['month'] === $month ? $monthGroups[$last]['span']++ : $monthGroups[] = ['month' => $month, 'span' => 1];
            }

            $range = Str::ucfirst($start->copy()->locale($locale)->isoFormat('LL')).' – '.$end->copy()->locale($locale)->isoFormat('LL');
        @endphp
        {{-- Relative: the cells' sr-only texts are placed in the scroller, not past it. Focusable to scroll with the keyboard. --}}
        <div
            class="relative overflow-x-auto rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current"
            tabindex="0"
            role="region"
            aria-label="{{ $range }}"
        >
            <table
                {{ $attributes->prefixed('month:')->classes('border-separate border-spacing-[3px]') }}
                wire:key="{{ TALLKit::elementId(prefix: 'heatmap-weeks', name: $startDay.'-'.$endDay) }}"
            >
                <caption {{ $attributes->prefixed('caption:')->classes('sr-only') }}>
                    {{ $range }}
                </caption>
                <thead>
                    <tr>
                        <td></td>
                        @foreach ($monthGroups as $group)
                            <th
                                {!! $weekdayAttributes !!}
                                scope="colgroup"
                                colspan="{{ $group['span'] }}"
                            >
                                {{-- A month with one week in the range has no room for its name. --}}
                                @if ($group['span'] > 1)
                                    {{ Str::ucfirst(\Illuminate\Support\Carbon::parse($group['month'].'-01')->locale($locale)->isoFormat('MMM')) }}
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($weekdays as $row => $weekday)
                        <tr>
                            <th
                                {!! $weekdayAttributes !!}
                                scope="row"
                            >
                                <abbr
                                    title="{{ $weekday->isoFormat('dddd') }}"
                                    class="no-underline"
                                >{{ $weekday->isoFormat('dd') }}</abbr>
                            </th>
                            @for ($week = 0; $week < $weekCount; $week++)
                                {!! $cell($firstDayOfGrid + ($week * 7 + $row) * 86400) !!}
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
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
                    wire:key="{{ TALLKit::elementId(prefix: 'heatmap-month', name: $month->format('Y-m')) }}"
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
                        {{-- A week with no day in the range (before start or after end) takes no row; filtered rather than @continue(...), which leaves Livewire's morph markers unpaired. --}}
                        @foreach (array_filter(array_chunk($cells, 7), fn ($week) => $monthKey.'-'.str_pad((string) max($week), 2, '0', STR_PAD_LEFT) >= $startDay && $monthKey.'-'.str_pad((string) min(array_filter($week)), 2, '0', STR_PAD_LEFT) <= $endDay) as $week)
                            <tr>
                                @foreach (array_pad($week, 7, null) as $day)
                                    {!! $day ? $cell(gmmktime(0, 0, 0, $month->month, $day, $month->year)) : '<td class="'.$cellSize.'"></td>' !!}
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endfor
        </div>
    @endif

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
