@props([
    'size' => null,
])
<div {{
    $attributes->dataKey('item-group')->classes(
        'overflow-hidden rounded-lg border border-zinc-200 divide-y divide-zinc-200 dark:border-white/10 dark:divide-white/10',
    )
}}>
    {{ $slot }}
</div>
