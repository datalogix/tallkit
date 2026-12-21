@props([
    'items' => null,
    'size' => null,
    'max' => null,
])
@if (collect($items)->isNotEmpty() || $slot->hasActualContent())
    @php
        $max = $max !== null ? max(1, (int) $max) : null;
        // Hand-written items are already rendered: count them in the slot to know what the button reveals.
        $written = substr_count((string) $slot, TALLKit::dataKey('timeline-item').'=');
        $total = collect($items)->count() + $written;
        $remaining = $max !== null ? max(0, $total - $max) : 0;
        $list = $attributes->dataKey('timeline')->whereDoesntStartWith(['item:', 'more:']);
    @endphp
    @if ($remaining > 0)
        <div
            x-data="timeline({{ Js::from(['max' => $max]) }})"
            wire:ignore.self
        >
    @endif
    <ol {{ $remaining > 0 ? $list->merge(['x-ref' => 'list']) : $list }}>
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
    @if ($remaining > 0)
        <tk:button
            :attributes="$attributes->prefixed('more:')"
            x-show="hidden > 0"
            x-on:click="expand"
            variant="ghost"
            size="sm"
            class="mt-2"
        >
            <span x-text="{{ Js::from(__('Show :count more')) }}.replace(':count', hidden)">{{ __('Show :count more', ['count' => $remaining]) }}</span>
        </tk:button>
        </div>
    @endif
@endif
