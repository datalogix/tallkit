@props([
    'items' => null,
    'size' => null,
    'searchable' => null,
    'noRecords' => null,
    'hideEmpty' => null,
    'clearOnSelect' => null,
    'fuseOptions' => null,
    'standalone' => null,
    'multiple' => null,
    'color' => null,
    'label' => null,
])
@php
    $hasSearchable = isset($search) || $searchable !== false;
    $listId = $attributes->get('items:id') ?? TALLKit::stableId('listbox');
@endphp
<div
    wire:ignore.self
    @if ($standalone !== false)
        x-data="listbox({{
            Js::from([
                'hideEmpty' => $hideEmpty,
                'clearOnSelect' => $clearOnSelect,
                'texts' => TALLKit::resultCountMessages(),
                ...($fuseOptions ?? []),
            ])
        }})"
    @endif
    {{
        $attributes
            ->whereDoesntStartWith(['search:', 'items:', 'item:', 'no-records:'])
            ->except(['aria-label', 'aria-labelledby', 'aria-describedby'])
            ->when($hasSearchable, fn ($attrs) => $attrs->classes('[:where(&)]:flex [:where(&)]:flex-col', TALLKit::gapBlock(size: $size, mode: 'small')))
    }}
>
    @isset($search)
        {{ $search }}
    @elseif ($searchable !== false)
        <tk:listbox.search
            :attributes="$attributes->prefixed('search:')"
            :$size
            :controls="$listId"
        />
    @endisset

    <tk:listbox.items
        :attributes="$attributes->prefixed('items:', with: ['item:'])
            ->merge($attributes->only(['aria-label', 'aria-labelledby', 'aria-describedby'])->translateAriaLabel()->getAttributes())
            ->when($hasSearchable, fn ($attrs) => $attrs->classes(TALLKit::sizeScaleClass(size: $size, name: 'max-h', values: ['48', '56', '64', '72', '80', '88', '96'])))"
        :aria-label="TALLKit::plainText($label) ?: null"
        :id="$listId"
        :$items
        :$size
        :$multiple
        :$color
    >
        {{ $slot }}
    </tk:listbox.items>

    @if ($hasSearchable)
        @isset($empty)
            <div
                {{ TALLKit::dataKey('listbox-no-records') }}
                hidden
                role="status"
                aria-live="polite"
            >{{ $empty }}</div>
        @elseif ($noRecords !== false)
            <tk:listbox.no-records
                :attributes="$attributes->prefixed('no-records:')"
                :$size
                :label="TALLKit::stringOr($noRecords)"
            />
        @endisset
    @endif
</div>
