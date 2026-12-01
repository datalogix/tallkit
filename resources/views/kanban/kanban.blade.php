@props([
    'size' => null,
])
<div {{
    $attributes
        ->dataKey('kanban')
        ->merge(['x-data' => 'kanban('.Js::from(['group' => TALLKit::generateId('kanban')]).')'])
        ->classes('flex items-start overflow-x-auto pb-2', TALLKit::gap(size: $size, mode: 'large'))
}}>
    {{ $slot }}
</div>
