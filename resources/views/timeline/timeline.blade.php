@props([
    'items' => null,
    'size' => null,
])
@if (collect($items)->isNotEmpty() || $slot->hasActualContent())
    <ol {{ $attributes->dataKey('timeline')->whereDoesntStartWith(['item:']) }}>
        {{ $slot }}

        @foreach (collect($items) as $index => $item)
            <tk:timeline.item
                :attributes="TALLKit::attributesMerge(
                    $attributes->prefixed('item:'),
                    TALLKit::attributesFromItem($item, 'title'),
                )->wireKey(TALLKit::generateId(prefix: 'timeline-item', name: (string) $index))"
            />
        @endforeach
    </ol>
@endif
