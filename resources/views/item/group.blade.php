@props([
    'size' => null,
    'empty' => null,
])
@if ($slot->hasActualContent())
    <div
        {{
            $attributes->withDataKey('item-group')
                ->whereDoesntStartWith(['empty:'])
                ->classes(
                    'overflow-hidden rounded-lg border border-zinc-200 divide-y divide-zinc-200 dark:border-white/10 dark:divide-white/10',
                    // In a flush card the group runs edge to edge: the card draws the border, the rows line up with its title and the first and last follow its corners, so their focus ring is not clipped.
                    '
                        [[data-tallkit-card-flush]>&]:rounded-[inherit] [[data-tallkit-card-flush]>&]:border-0
                        [[data-tallkit-card-flush]>&]:*:px-(--tallkit-card-padding)
                        [[data-tallkit-card-flush]>&]:*:first:rounded-t-[inherit] [[data-tallkit-card-flush]>&]:*:last:rounded-b-[inherit]
                    ',
                )
        }}
    >
        {{ $slot }}
    </div>
@elseif ($empty !== false)
    @if ($empty instanceof \Illuminate\View\ComponentSlot && $empty->hasActualContent())
        {{ $empty }}
    @else
        <tk:empty
            :attributes="TALLKit::attributesMerge(['container:class' => $attributes->get('class')], $attributes->prefixed('empty:'))"
            :title="TALLKit::hasContent($empty) ? $empty : null"
            :$size
        />
    @endif
@endif
