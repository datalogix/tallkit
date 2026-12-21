@props([
    'label' => null,
])
<div {{
    $attributes
        ->dataKey('property-group')
        ->classes('flex flex-wrap items-center gap-1')
        ->merge(TALLKit::hasContent($label) ? ['role' => 'group', 'aria-label' => TALLKit::translate($label)] : [])
}}>
    {{ $slot }}
</div>
