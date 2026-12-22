@aware(['horizontalLines', 'stack' => null])
<tbody {{
    $attributes->classes([
        'divide-y divide-zinc-800/10 dark:divide-white/20 [&:not(:has(*))]:border-t-0!' => $horizontalLines !== false,
    ])->merge(TALLKit::tableStacked($stack) ? ['role' => 'rowgroup'] : [])
}}>
    {{ $slot }}
</tbody>
