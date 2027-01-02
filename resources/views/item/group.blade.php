@props([
    'size' => null,
    'empty' => null,
    'sortable' => null,
])
@php
    $sortable = filter_var($sortable, FILTER_VALIDATE_BOOLEAN);
    $models = $attributes->whereStartsWith(['wire:model', 'x-model']);
    // In a plain form the order goes as one name[] input per key, and comes back from old() after a failed validation.
    $name = $sortable ? ($attributes->get('field:name') ?? $attributes->get('name')) : null;
    $listName = filled($name) ? Str::finish(Str::before($name, '[]'), '[]') : null;
    $old = $listName ? TALLKit::fieldOldValue(TALLKit::errorKey(Str::before($name, '[]'))) : null;
    $old = is_array($old) ? array_values(array_filter(array_map('strval', array_filter($old, 'is_scalar')), 'strlen')) : [];
@endphp
@if (TALLKit::rendersSlot($slot))
    <div
        {{
            $attributes->withDataKey('item-group')
                ->whereDoesntStartWith(['empty:', 'wire:model', 'x-model', 'field:'])
                ->when($sortable, fn ($attrs) => $attrs->except('name')->withDataKey('sortable')->merge([
                    'x-data' => 'sortableList('.Js::from(['named' => (bool) $listName, 'old' => $old, 'texts' => [
                        'grabbed' => __(':name grabbed, position :position of :total. Use the arrow keys to move it, Space to drop it, Escape to cancel.'),
                        'moved' => __(':name moved to position :position of :total.'),
                        'dropped' => __(':name dropped at position :position of :total.'),
                        'cancelled' => __('Reorder cancelled. :name is back at position :position of :total.'),
                    ]]).')',
                    'x-sort' => 'sorted($item)',
                    'x-sort:config' => '{ draggable: '.Js::from(TALLKit::dataSelector('sortable-item')).', animation: '.TALLKit::sortAnimation().' }',
                ]))
                ->classes(
                    'overflow-hidden rounded-lg border border-zinc-200 divide-y divide-zinc-200 dark:border-white/10 dark:divide-white/10',
                    // In a flush card the group runs edge to edge: the card draws the border, the rows line up with its title and the first and last follow its corners, so their focus ring is not clipped.
                    '
                        [[data-tallkit-card-flush]>&]:rounded-[inherit] [[data-tallkit-card-flush]>&]:border-0
                        [[data-tallkit-card-flush]>&]:*:px-(--tallkit-card-padding)
                        [[data-tallkit-card-flush]>&]:*:first-of-type:rounded-t-[inherit] [[data-tallkit-card-flush]>&]:*:last:rounded-b-[inherit]
                    ',
                )
        }}
    >
        @if ($sortable && ($models->isNotEmpty() || $listName))
            {{-- First, so the last row keeps its place under the group's divide and corner rules. --}}
            <input
                type="hidden"
                {{ $attributes->prefixed('field:')->except('name')->merge($models->getAttributes())->withDataKey('sortable-field') }}
            />

            @if ($listName && ! TALLKit::isRenderingLivewire())
                <template x-for="key in value">
                    <input
                        type="hidden"
                        name="{{ $listName }}"
                        :value="key"
                    />
                </template>
            @endif
        @endif

        {{ $slot }}
    </div>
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
