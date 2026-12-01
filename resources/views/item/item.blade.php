@aware(['size'])
@props([
    'size' => null,
    'icon' => null,
    'title' => null,
    'description' => null,
    'actions' => null,
])
<tk:content
    :attributes="$attributes->withProps(get_defined_vars(), ['icon' => null, 'title' => null, 'description' => null])
        ->dataKey('item')
        ->merge(['container:class' => 'min-w-48', 'title:size' => TALLKit::adjustSize(size: $size), 'description:variant' => 'subtle'])
        ->classes(
            'flex-wrap',
            TALLKit::padding(size: $size, mode: 'large'),
            '[:not([data-tallkit-item-group])>&]:rounded-lg [:not([data-tallkit-item-group])>&]:border [:not([data-tallkit-item-group])>&]:border-zinc-200 dark:[:not([data-tallkit-item-group])>&]:border-white/10',
        )
    "
    :$size
    :$actions
>
    {{ $slot }}
</tk:content>
