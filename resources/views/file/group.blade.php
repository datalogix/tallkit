@props([
    'items' => null,
    'list' => null,
    'label' => null,
    'size' => null,
])
<div {{
    $attributes->whereDoesntStartWith('file:')
        ->dataKey('file-group')
        ->merge(['role' => 'group'])
        ->merge(TALLKit::hasContent($label) ? ['aria-label' => TALLKit::translate($label)] : [])
        ->classes(
            'flex',
            $list ? 'flex-col' : 'flex-wrap items-center',
            TALLKit::gap(size: $size),
        )
}}>
    @foreach (collect($items) as $item)
        <tk:file
            :attributes="TALLKit::attributesMerge($attributes->prefixed('file:'), TALLKit::attributesFromItem($item, 'url'))"
            :$size
        />
    @endforeach

    {{ $slot }}
</div>
