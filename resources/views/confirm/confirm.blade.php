@props([
    'name' => null,
    'size' => null,
])
@php
    $name ??= TALLKit::stableId('confirm');
@endphp
{{-- One dialog, asked by tallkit.confirm(): each question brings its texts, the ones below are its defaults. --}}
<div
    {{ TALLKit::dataKey('confirm') }}
    x-data="confirmDialog({{
        Js::from([
            'name' => $name,
            'title' => __('Are you sure?'),
            'message' => __('Do you really want to proceed with this action?'),
            'confirmLabel' => __('Confirm'),
            'cancelLabel' => __('Cancel'),
        ])
    }})"
>
    <tk:modal.confirm
        :attributes="$attributes"
        :$name
        :$size
        title:x-text="title"
        subtitle:x-text="message"
        x-on:closed="answer(false)"
    >
        <x-slot:actions>
            {{-- Focus starts on the way out: an Enter pressed out of habit mustn't confirm. --}}
            <tk:modal.close
                label="Cancel"
                content:x-text="cancelLabel"
                :$size
                autofocus
            />

            {{-- Two buttons: the variant is set here, whether the question is dangerous only when it is asked. --}}
            <tk:button
                x-show="! danger"
                label="Confirm"
                content:x-text="confirmLabel"
                variant="inverse"
                class="ms-auto"
                :$size
                x-on:click="answer(true)"
                :attributes="TALLKit::attributesMerge()->withDataKey('modal-auto-close')"
            />

            <tk:button
                x-show="danger"
                x-cloak
                label="Confirm"
                content:x-text="confirmLabel"
                variant="danger"
                class="ms-auto"
                :$size
                x-on:click="answer(true)"
                :attributes="TALLKit::attributesMerge()->withDataKey('modal-auto-close')"
            />
        </x-slot:actions>
    </tk:modal.confirm>
</div>
