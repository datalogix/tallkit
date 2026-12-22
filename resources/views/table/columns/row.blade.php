@aware(['draggable' => null, 'stack' => null])
<tr {{
    $attributes->merge($draggable ? [
        'x-sort.ghost' => 'columnSorted($el, $item)',
        'x-sort:config' => 'columnSortConfig()',
    ] : [], escape: false)
        ->merge(TALLKit::tableStacked($stack) ? ['role' => 'row'] : [])
}}>
    {{ $slot }}
</tr>
