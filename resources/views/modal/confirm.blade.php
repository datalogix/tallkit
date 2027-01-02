@props([
    'size' => null,
    'confirm' => null,
    'cancel' => null,
    'variant' => null,
    'autoClose' => null,
    'phrase' => null,
    'title' => null,
    'subtitle' => null,
    'actions' => null,
    'description' => null,
    'prepend' => null,
    'append' => null,
])
@php
    $variant = $variant === 'delete' ? 'danger' : $variant;
    $phrase = TALLKit::hasContent($phrase) ? trim((string) $phrase) : null;
@endphp
<tk:modal
    :attributes="$attributes->withProps(get_defined_vars(), ['description' => null, 'prepend' => null, 'append' => null])->whereDoesntStartWith(['actions:', 'cancel:', 'confirm:', 'phrase:'])
        ->merge($phrase === null ? [] : ['section:x-data' => 'confirmPhrase('.Js::from($phrase).')'])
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
    @if (TALLKit::hasContent($slot))
        <x-slot:trigger>{{ $slot }}</x-slot:trigger>
    @endif

    @isset($phrase)
        <x-slot:append>
            {{ $append }}

            {{-- The field takes the focus: nothing else can be done before it matches. --}}
            <div class="pt-2">
                <tk:input
                    :attributes="$attributes->prefixed('phrase:')"
                    :label="TALLKit::translated(__('Type :text to confirm', ['text' => $phrase]))"
                    x-bind:value="typed"
                    x-on:input="typed = $event.target.value"
                    x-on:keydown.enter.prevent="matched && $refs.confirm?.click()"
                    autocomplete="off"
                    autocapitalize="off"
                    spellcheck="false"
                    autofocus
                />
            </div>
        </x-slot:append>
    @endisset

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
                    ->withDataKey($autoClose === false ? null : 'modal-auto-close')
                    ->merge($phrase === null ? [] : ['x-ref' => 'confirm', 'x-bind:disabled' => '! matched'])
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
