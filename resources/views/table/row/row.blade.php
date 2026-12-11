@aware(['hover', 'striped', 'verticalLines', 'rowSelection'])
@php
    // The empty state is no record: highlighted on hover, it would look like one to click.
    $isNoRecords = $attributes->get('data-role') === 'no-records';
@endphp
<tr
    {{
        $attributes->classes([
            'data-[state=checked]:bg-zinc-100 dark:data-[state=checked]:bg-zinc-700/50 transition-colors' => $rowSelection,
            'data-[state=checked]:even:bg-white! dark:data-[state=checked]:even:bg-zinc-700/50! transition-colors' => $rowSelection && $striped,
            'hover:bg-zinc-50 dark:hover:bg-zinc-700/80' => $hover && ! $isNoRecords,
            'even:bg-zinc-100 dark:even:bg-zinc-700/50' => $striped,
            'hover:even:bg-zinc-50! dark:hover:even:bg-zinc-700/80!' => $striped && $hover && ! $isNoRecords,
            'divide-x divide-zinc-800/10 dark:divide-white/20' => $verticalLines,
            'group',
        ])
    }}
    role="row"
>
    {{ $slot }}
</tr>
