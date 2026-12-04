@props([
    'list' => null,
    'variant' => null,
    'size' => null,
    'scrollable' => null,
    'items' => null,
    'indicator' => null,
    'label' => null,
    'persist' => null,
])
@php
    $list = (bool) $list;
    $persistKey = 'nav-indicator-'.($attributes->get('id') ?? TALLKit::stableId('nav'));
@endphp
@if ($slot->hasActualContent() || collect($items)->isNotEmpty())
    @if (Str::of($slot)->trim()->startsWith('<'.'nav'))
        {{ $slot }}
    @else
        <nav
            {{
                $attributes
                    ->dataKey('nav')
                    ->whereDoesntStartWith(['item:', 'indicator:'])
                    ->merge(['aria-label' => TALLKit::hasContent($label) ? TALLKit::translate($label) : null])
                    ->classes(
                        '
                            relative flex flex-1
                            border-zinc-800/10 dark:border-white/10
                        ',
                        TALLKit::neutralText(),
                        TALLKit::fontSize(size: $size, weight: true),
                        TALLKit::gap(size: $size),
                    )
                    ->classes(match ($list) {
                        true => [
                            'flex-col overflow-visible min-h-auto',
                            match ($indicator) {
                                'line-left' => 'pl-2 border-l-2',
                                'line-right' => 'pr-2.5 border-r-2',
                                default => '',
                            },
                        ],
                        default => [
                            'flex-row items-center',
                            $scrollable ? 'overflow-x-auto overflow-y-hidden' : 'overflow-auto',
                            match ($indicator) {
                                'line-top' => 'pt-3',
                                'line-bottom' => 'pb-3',
                                default => '',
                            },
                        ],
                    })
            }}
        >
            @foreach (collect($items) as $item)
                <tk:nav.item
                    :attributes="TALLKit::attributesMerge($attributes->prefixed('item:'), TALLKit::attributesFromItem($item))"
                    :$size
                />
            @endforeach

            {{ $slot }}
        </nav>

        @php
            $indicatorMode = match ($list) {
                true => in_array($indicator, ['line-left', 'line-right']) ? $indicator : 'bg',
                default => in_array($indicator, ['line-top', 'line-bottom']) ? $indicator : 'bg',
            };
        @endphp
        {{-- persist is a Livewire directive: without Livewire it is printed as text. --}}
        {{-- Not inside an @persist of the app's own: Livewire loses a persisted element nested in another. --}}
        @if ($indicator !== false && $persist !== false && TALLKit::isLivewireInstalled())
            @persist($persistKey)
                <tk:nav.indicator
                    :attributes="$attributes->prefixed('indicator:')->except('mode')"
                    :mode="$indicatorMode"
                />
            @endpersist
        @elseif ($indicator !== false)
            <tk:nav.indicator
                :attributes="$attributes->prefixed('indicator:')->except('mode')"
                :mode="$indicatorMode"
            />
        @endif
    @endif
@endif
