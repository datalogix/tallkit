@props([
    'size' => null,
    'empty' => null,
])
@if ($slot->hasActualContent())
    <div {{
        $attributes->dataKey('item-group')
            ->whereDoesntStartWith(['empty:'])
            ->classes(
                'overflow-hidden rounded-lg border border-zinc-200 divide-y divide-zinc-200 dark:border-white/10 dark:divide-white/10',
            )
    }}>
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
