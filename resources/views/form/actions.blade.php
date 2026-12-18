@props([
    'label' => null,
    'icon' => null,
    'cancel' => null,
    'sticky' => true,
])
<div {{
    $attributes
        ->dataKey('form-actions')
        ->whereDoesntStartWith(['submit:', 'cancel:'])
        ->merge(['x-data' => $sticky ? 'formActions' : null, 'wire:ignore.self' => $sticky ? true : null])
        ->classes('flex flex-wrap items-center justify-end gap-2 py-4')
        ->classes([
            'sticky -bottom-px z-10 border-t border-transparent' => $sticky,
            'data-stuck:border-zinc-800/15 data-stuck:bg-white data-stuck:shadow-[0_-4px_6px_-1px_--theme(--color-black/10%)]' => $sticky,
            'dark:data-stuck:border-white/15 dark:data-stuck:bg-zinc-900 dark:data-stuck:shadow-[0_-4px_6px_-1px_--theme(--color-black/40%)]' => $sticky,
        ])
}}>
    {{ $slot }}

    @if (TALLKit::hasContent($cancel))
        <tk:button
            :attributes="$attributes->prefixed('cancel:')"
            :href="$cancel"
            variant="ghost"
            :label="__('Cancel')"
        />
    @endif

    <tk:submit
        :attributes="$attributes->prefixed('submit:')"
        :$label
        :$icon
        variant="primary"
    />
</div>
