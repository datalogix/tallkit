@props([
    'items' => null,
    'columns' => null,
    'inline' => null,
    'divided' => null,
    'size' => null,
    'placeholder' => '—',
    'empty' => null,
])
@php
    $items = collect($items);
@endphp
@if ($items->isNotEmpty() || TALLKit::rendersSlot($slot))
    <dl {{
        $attributes
            ->withDataKey('data-list')
            ->whereDoesntStartWith(['item:', 'label:', 'value:', 'empty:'])
            ->classes(
                $inline ? 'flex flex-col' : 'grid grid-cols-1',
                $inline ? null : match ((int) $columns) {
                    2 => 'sm:grid-cols-2',
                    3 => 'sm:grid-cols-2 lg:grid-cols-3',
                    4 => 'sm:grid-cols-2 lg:grid-cols-4',
                    default => null,
                },
                $divided ? 'divide-y divide-zinc-200 dark:divide-white/10' : TALLKit::gap(size: $size, mode: 'large'),
                // In a flush card the items line up with its title: divided, each row runs edge to edge between the lines.
                $divided ? '[[data-tallkit-card-flush]>&]:*:px-(--tallkit-card-padding)' : '[[data-tallkit-card-flush]>&]:px-(--tallkit-card-padding) [[data-tallkit-card-flush]>&]:pb-(--tallkit-card-padding)',
            )
    }}>
        {{ $slot }}

        @foreach ($items as $label => $value)
            <tk:data-list.item
                :attributes="TALLKit::attributesMerge(
                    $attributes->prefixed('item:'),
                    $attributes->whereStartsWith(['label:', 'value:']),
                    TALLKit::attributesFromItem(
                        is_array($value) && Arr::isAssoc($value)
                            ? [...(is_string($label) ? ['label' => $label] : []), ...$value]
                            : ['label' => is_string($label) ? $label : null, 'value' => is_array($value) ? implode(', ', $value) : $value],
                    ),
                )->wireKey(TALLKit::elementId(prefix: 'data-list-item', name: (string) $loop->index))"
            />
        @endforeach
    </dl>
@elseif ($empty !== false)
    @if ($empty instanceof \Illuminate\View\ComponentSlot && TALLKit::hasContent($empty))
        {{ $empty }}
    @else
        <tk:empty
            :attributes="TALLKit::attributesMerge(['container:class' => $attributes->get('class')], $attributes->prefixed('empty:'))"
            :title="TALLKit::hasContent($empty) ? $empty : null"
            :$size
        />
    @endif
@endif
