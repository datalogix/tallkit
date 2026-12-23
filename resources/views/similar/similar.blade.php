@props([
    'items' => null,
    'value' => null,
    'itemKey' => 'id',
    'itemLabel' => 'name',
    'select' => null,
    'href' => null,
    'confirm' => 'confirmSimilar',
    'cancel' => 'cancelSimilar',
    'message' => null,
    'size' => null,
])
@php
    $component = TALLKit::livewireComponent();
    $items = collect($items ?? ($component && property_exists($component, 'similar') ? $component->similar : []));
    $similar = $component?->getAttributes()->whereInstanceOf(\TALLKit\Livewire\Similar::class)->first();
    $value ??= $similar?->getValue();
    $updating = (bool) $similar?->getRecord()?->exists;
    $same = $items->contains(fn ($item) => data_get($item, 'same'));
    $items = $items->sortByDesc(fn ($item) => (bool) data_get($item, 'same'));
    $id = $attributes->get('id') ?? TALLKit::stableId('similar');
    $message ??= match (true) {
        $same => 'Use the existing record or change the name.',
        ! TALLKit::hasContent($value) => 'Do you want to continue anyway?',
        $updating => TALLKit::translated(__('Do you want to save ":value" anyway?', ['value' => $value])),
        default => TALLKit::translated(__('Do you want to create ":value" anyway?', ['value' => $value])),
    };
@endphp
@if ($items->isNotEmpty())
    <tk:alert
        :attributes="$attributes->whereDoesntStartWith(['items:', 'item:', 'select:', 'confirm:', 'cancel:', 'actions:'])
            ->merge(['id' => $id, 'title' => $same ? 'This record already exists' : 'Similar records found'])"
        type="warning"
        :$size
    >
        <x-slot:append>
            <ul {{ $attributes->prefixed('items:')->classes('my-3 rounded-md bg-white/60 dark:bg-black/20 divide-y divide-black/10 dark:divide-white/10') }}>
                @foreach ($items as $item)
                    @php($key = data_get($item, $itemKey))
                    <li
                        wire:key="{{ $id }}-{{ $key }}"
                        {{ $attributes->prefixed('item:')->classes($select || $href ? 'p-0.5' : 'px-3 py-2') }}
                    >
                        @if ($select || $href)
                            @php($selectAttrs = $attributes->prefixed('select:'))
                            @php($action = $href ? null : $select.'('.Js::from($key).')')
                            <tk:element
                                :attributes="$selectAttrs->except('label')
                                    ->merge($action ? ['wire:target' => $action, 'wire:loading.attr' => 'disabled'] : [])
                                    ->classes('flex w-full items-center justify-between gap-3 rounded px-2.5 py-1.5 text-start cursor-pointer hover:bg-black/5 dark:hover:bg-white/5 disabled:opacity-disabled disabled:cursor-default focus-visible:tallkit-focus-outline focus-visible:-outline-offset-2')"
                                :href="$href ? value($href, $item) : null"
                                :$action
                            >
                                <span class="flex items-center gap-2">
                                    {{ data_get($item, $itemLabel) }}

                                    @if (data_get($item, 'same'))
                                        <tk:badge
                                            label="Same name"
                                            size="xs"
                                        />
                                    @endif
                                </span>

                                <span class="flex shrink-0 items-center gap-1 text-xs font-medium opacity-75">
                                    {{ $selectAttrs->plainText('label', $href ? 'Open' : 'Use this') }}
                                    <tk:icon
                                        icon="mdi:chevron-right"
                                        class="size-4 rtl:rotate-180"
                                    />
                                </span>
                            </tk:element>
                        @else
                            <span class="flex items-center gap-2">
                                {{ data_get($item, $itemLabel) }}

                                @if (data_get($item, 'same'))
                                    <tk:badge
                                        label="Same name"
                                        size="xs"
                                    />
                                @endif
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>

            <tk:text
                :label="$message"
                variant="none"
                :$size
            />

            <div {{ $attributes->prefixed('actions:')->classes('flex items-center gap-2 mt-3') }}>
                @unless ($same)
                    <tk:button
                        :attributes="$attributes->prefixed('confirm:')->merge(['label' => $updating ? 'Save anyway' : 'Create anyway'])"
                        :action="$confirm"
                        variant="warning"
                        :$size
                    />
                @endunless

                <tk:button
                    :attributes="$attributes->prefixed('cancel:')->merge(['label' => 'Cancel'])"
                    :action="$cancel"
                    :$size
                />
            </div>
        </x-slot:append>
    </tk:alert>
@endif
