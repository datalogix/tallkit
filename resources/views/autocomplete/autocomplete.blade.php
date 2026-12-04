@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'hideEmpty' => true,
    'clearOnSelect' => false,
    'fuseOptions' => null,
])
@php
    $items = collect(TALLKit::parseOptions(attributes: $attributes))
        ->flatMap(fn ($label, $value) => is_array($label) ? array_values($label) : [$label])
        ->all();

    // A clone, so the tk:input below still gets the attributes fieldContext() consumes.
    [, , $label, , , , $id] = (clone $attributes)->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $listboxId = $attributes->prefixed('items:')->get('id') ?? TALLKit::stableId('listbox', $attributes->get('name'));
@endphp
<div
    wire:ignore.self
    x-data="autocomplete({{
        Js::from([
            'hideEmpty' => $hideEmpty,
            'clearOnSelect' => $clearOnSelect,
            'texts' => [
                'none' => __('No records found'),
                'one' => __(':count result available'),
                'other' => __(':count results available'),
            ],
            ...($fuseOptions ?? []),
        ])
    }})"
    {{
        $attributes->prefixed('container:')
            ->merge(['wire:key' => $attributes->get('wire:key')])
            ->classes('[:where(&)]:w-full relative')
    }}
>
    <tk:input
        :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())->whereDoesntStartWith(['container:', 'popover:', 'items:'])->except('wire:key')"
        :$size
        role="combobox"
        aria-autocomplete="list"
        aria-haspopup="listbox"
        :aria-controls="$listboxId"
        autocomplete="off"
    />

    <tk:popover
        :attributes="$attributes->prefixed('popover:')"
        :$size
        animation="none"
    >
        <tk:listbox.items
            :attributes="$attributes->prefixed('items:')"
            :$items
            :$size
            :id="$listboxId"
            :aria-labelledby="TALLKit::hasContent($label) ? $id.'-label' : null"
        >
            {{ $slot }}
        </tk:listbox.items>
    </tk:popover>
</div>
