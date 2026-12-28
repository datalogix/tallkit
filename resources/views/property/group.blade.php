@props([
    'label' => null,
])
<div {{
    $attributes
        ->withDataKey('property-group')
        ->classes('flex flex-wrap items-center gap-1')
        ->ariaLabel($label)
        ->merge(TALLKit::hasContent($label) ? ['role' => 'group'] : [])
}}>
    {{ $slot }}
</div>
