@props([
    'items' => null,
    'size' => null,
    'max' => null,
    // Read by the items through @aware: card puts each one's content in a bordered box.
    'variant' => null,
])
@if (collect($items)->isNotEmpty() || $slot->hasActualContent())
    @php
        $max = $max !== null ? max(1, (int) $max) : null;
        // Hand-written items are already rendered: count them in the slot to know what the button reveals.
        $written = substr_count((string) $slot, TALLKit::dataKey('timeline-item').'=');
        $total = collect($items)->count() + $written;
        $remaining = $max !== null ? max(0, $total - $max) : 0;
        $list = $attributes->dataKey('timeline')->whereDoesntStartWith(['item:', 'more:']);
        // Until Alpine starts, CSS hides the items past max, those written by hand included; written out for Tailwind.
        // Past 10, Alpine hides them when it starts.
        $hideUntilReady = match ($max) {
            1 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+2)]:hidden',
            2 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+3)]:hidden',
            3 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+4)]:hidden',
            4 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+5)]:hidden',
            5 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+6)]:hidden',
            6 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+7)]:hidden',
            7 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+8)]:hidden',
            8 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+9)]:hidden',
            9 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+10)]:hidden',
            10 => '[&:not([data-tallkit-timeline-ready])>ol>li:nth-child(n+11)]:hidden',
            default => null,
        };
    @endphp
    {{-- With max, the wrapper stays whatever the count, so a Livewire update that changes it keeps the state. --}}
    @if ($max !== null)
        <div
            x-data="timeline({{ Js::from(['max' => $max]) }})"
            @if ($hideUntilReady)
                class="{{ $hideUntilReady }}"
            @endif
            wire:ignore.self
        >
    @endif
    <ol {{ $max !== null ? $list->merge(['x-ref' => 'list']) : $list }}>
        {{ $slot }}

        @foreach (collect($items) as $index => $item)
            <tk:timeline.item
                :attributes="TALLKit::attributesMerge(
                    $attributes->prefixed('item:'),
                    TALLKit::attributesFromItem($item, 'title'),
                )->wireKey(TALLKit::generateId(prefix: 'timeline-item', name: (string) $index))
                    ->merge($remaining > 0 && $written + $loop->index >= $max ? ['hidden' => true] : [])"
            />
        @endforeach
    </ol>
    @if ($max !== null)
        <tk:button
            :attributes="$attributes->prefixed('more:')->merge($remaining > 0 ? [] : ['style' => 'display: none'])"
            x-show="hidden > 0"
            x-on:click="expand"
            variant="ghost"
            size="sm"
            class="mt-2"
        >
            <span x-text="{{ TALLKit::jsTranslate('Show :count more', ['count' => 'hidden']) }}">{{ __('Show :count more', ['count' => $remaining]) }}</span>
        </tk:button>
        </div>
    @endif
@endif
