@props([
    'size' => null,
    // Read by the cards through @aware: a card moves with the keyboard only inside a board.
    'board' => true,
])
<div {{
    $attributes
        ->withDataKey('kanban')
        ->merge(['x-data' => 'kanban('.Js::from(['group' => TALLKit::stableId('kanban'), 'texts' => [
            'grabbed' => __(':name grabbed in :column, position :position of :total. Use the arrow keys to move it, Space to drop it, Escape to cancel.'),
            'moved' => __(':name moved to :column, position :position of :total.'),
            'dropped' => __(':name dropped in :column, position :position of :total.'),
            'cancelled' => __('Move cancelled. :name is back in :column, position :position of :total.'),
        ]]).')'])
        ->classes('flex items-start overflow-x-auto pb-2', TALLKit::gap(size: $size, mode: 'large'))
}}>
    {{ $slot }}
</div>
