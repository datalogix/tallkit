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
            'phraseHint' => __('Type :text to confirm'),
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
        <x-slot:append>
            {{-- Rendered only for a question with a phrase: the modal's autofocus then lands on it, before Cancel. --}}
            <template x-if="phrase">
                <div class="pt-2">
                    <tk:input
                        label="Type :text to confirm"
                        label:content:x-text="$tallkit.format(phraseHint, { text: phrase })"
                        x-bind:value="typed"
                        x-on:input="typed = $event.target.value"
                        x-on:keydown.enter.prevent="matched && (answer(true), $el.closest('dialog').close())"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        autofocus
                    />
                </div>
            </template>
        </x-slot:append>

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
                x-bind:disabled="! matched"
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
                x-bind:disabled="! matched"
                :attributes="TALLKit::attributesMerge()->withDataKey('modal-auto-close')"
            />
        </x-slot:actions>
    </tk:modal.confirm>
</div>
