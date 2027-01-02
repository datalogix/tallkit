@props([
    'items' => null,
    'size' => null,
    'multiple' => null,
    'color' => null,
    'id' => null,
])
@php
    $id ??= TALLKit::stableId('listbox');
@endphp
<ul
    {{
        $attributes
            ->merge(['id' => $id])
            ->whereDoesntStartWith(['item:'])
            ->classes(
                '
                    overflow-auto
                    overscroll-contain
                    scroll-py-1

                    outline-none
                    focus-visible:outline-2
                    focus-visible:outline-solid
                    focus-visible:outline-offset-0
                    focus-visible:ring-2
                ',
                TALLKit::controlFocusRing(color: $color) ?? 'tallkit-control-focus-ring',
                TALLKit::roundedSize(size: $size),
                TALLKit::spaceBlock(size: $size, mode: 'smallest')
            )
            ->when($multiple, fn ($attrs) => $attrs->merge(['aria-multiselectable' => 'true']))
    }}
    role="listbox"
    x-bind:tabindex="input || filteredItems.length === 0 ? -1 : 0"
>
    {{ $slot }}

    @foreach (collect($items) as $index => $item)
        <tk:listbox.item
            :attributes="TALLKit::attributesMerge($attributes->prefixed('item:'), TALLKit::attributesFromItem($item))
                ->wireKey(TALLKit::elementId(prefix: 'listbox-item', name: $id.'-'.data_get($item, 'value', $index)))
            "
            :$size
        />
    @endforeach
</ul>
