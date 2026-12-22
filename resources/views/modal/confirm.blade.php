@props([
    'size' => null,
    'confirm' => null,
    'cancel' => null,
    'variant' => null,
    'autoClose' => null,
    'title' => null,
    'subtitle' => null,
    'actions' => null,
    'description' => null,
    'prepend' => null,
    'append' => null,
])
@php
    // `delete` is the old name of the danger variant.
    $variant = $variant === 'delete' ? 'danger' : $variant;
@endphp
<tk:modal
    :attributes="$attributes->withProps(get_defined_vars(), ['description' => null, 'prepend' => null, 'append' => null])->whereDoesntStartWith(['actions:', 'cancel:', 'confirm:'])
        ->classes('[:where(&)]:max-w-sm')"
    role="alertdialog"
    :$size
    :title="$title ?? match ($variant) {
        default => 'Are you sure?',
        'danger' => 'Do you really want to delete this record?',
    }"
    :subtitle="$subtitle ?? match ($variant) {
        default => 'Do you really want to proceed with this action?',
        'danger' => 'This action is permanent and cannot be undone. All related data will be lost.',
    }"
>
    @if ($slot->hasActualContent())
        <x-slot:trigger>{{ $slot }}</x-slot:trigger>
    @endif

    <div {{ $attributes->prefixed('actions:')->classes('flex items-center gap-2 mt-10') }}>
        @isset($actions)
            {{ $actions }}
        @else
            {{-- Focus starts on the way out: an Enter pressed out of habit mustn't confirm. --}}
            <tk:modal.close
                :attributes="$attributes->prefixed('cancel:')"
                label="Cancel"
                :$size
                :action="$cancel"
                autofocus
            />

            <tk:button
                :attributes="$attributes->prefixed('confirm:')
                    ->dataKey($autoClose === false ? null : 'modal-auto-close')
                    ->classes('ms-auto')"
                label="Confirm"
                :$size
                :action="$confirm"
                x-on:click="$dispatch('confirmed')"
                :variant="match ($variant) {
                    default => 'inverse',
                    'danger' => 'danger',
                }"
            />
        @endisset
    </div>
</tk:modal>
