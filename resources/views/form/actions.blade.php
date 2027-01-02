@props([
    'label' => null,
    'icon' => null,
    'cancel' => null,
    'sticky' => true,
    'disabled' => null,
])
<div {{
    $attributes
        ->withDataKey('form-actions')
        ->whereDoesntStartWith(['submit:', 'cancel:'])
        ->merge(['x-data' => $sticky ? 'formActions' : null, 'wire:ignore.self' => $sticky ? true : null])
        ->classes('flex flex-wrap items-center justify-end gap-2 py-4')
        ->classes(['max-sm:flex-col-reverse max-sm:items-stretch' => $cancel === true])
        ->classes([
            'sticky -bottom-px z-10 border-t border-transparent' => $sticky,
            'data-stuck:border-zinc-800/15 data-stuck:bg-white data-stuck:shadow-[0_-4px_6px_-1px_--theme(--color-black/10%)]' => $sticky,
            'dark:data-stuck:border-white/15 dark:data-stuck:bg-zinc-900 dark:[dialog_&]:data-stuck:bg-zinc-800 dark:data-stuck:shadow-[0_-4px_6px_-1px_--theme(--color-black/40%)]' => $sticky,
        ])
}}>
    {{ $slot }}

    {{-- In a modal, Cancel closes it: the modal closes on a click on any modal.close inside it. --}}
    @if ($cancel === true)
        <tk:modal.close
            :attributes="$attributes->prefixed('cancel:')"
            variant="ghost"
            label="Cancel"
        />
    @elseif (TALLKit::hasContent($cancel))
        <tk:button
            :attributes="$attributes->prefixed('cancel:')"
            :href="$cancel"
            variant="ghost"
            label="Cancel"
        />
    @endif

    {{-- The row only holds buttons: disabled is for the submit, as on a button. --}}
    <tk:submit
        :attributes="$attributes->prefixed('submit:')->merge(TALLKit::isAttributeEnabled($disabled) ? ['disabled' => true] : [])"
        :$label
        :$icon
        variant="primary"
    />
</div>
