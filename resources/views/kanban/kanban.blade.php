@props([
    'size' => null,
])
<div {{
    $attributes
        ->withDataKey('kanban')
        ->merge(['x-data' => 'kanban('.Js::from(['group' => TALLKit::stableId('kanban')]).')'])
        ->classes('flex items-start overflow-x-auto pb-2', TALLKit::gap(size: $size, mode: 'large'))
}}>
    {{ $slot }}
</div>
