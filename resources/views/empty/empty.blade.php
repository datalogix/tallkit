@props([
    'size' => null,
    'icon' => null,
    'title' => null,
    'description' => null,
    'actions' => null,
    'border' => null,
    'search' => null,
    'term' => null,
])
@php
    // search names the property or query parameter a search box fills, as tk:table.toolbar's searchable does.
    $searchName = is_string($search) && $search !== '' ? $search : ($search === true ? 'search' : null);
    $searchState = $searchName ? TALLKit::tableSearch($searchName) : null;
    $term = TALLKit::hasContent($term) ? TALLKit::plainText($term) : ($searchState['value'] ?? '');
    $searching = $term !== '';
    $clearSearch = match (true) {
        ! $searching || $searchState === null => null,
        $searchState['model'] !== null => ['wire:click' => '$set('.Js::from($searchState['model']).', \'\')'],
        default => TALLKit::tableFilterRemoval($searchName),
    };
    $icon ??= $searching ? 'mdi:search' : 'mdi:inbox-outline';
    $title = match (true) {
        TALLKit::hasContent($title) => $title,
        $searching => TALLKit::translated(__('No results for “:term”', ['term' => $term])),
        default => 'No records found',
    };
@endphp
<div {{
    $attributes->prefixed('container:')
        ->withDataKey('empty')
        ->classes(
            'flex justify-center text-center',
            TALLKit::roundedSize(size: $size, mode: 'large'),
            TALLKit::padding(size: $size, mode: 'largest'),
            TALLKit::borderStyle(style: $border),
            $border ? 'border-zinc-300 dark:border-white/20' : null,
        )
}}>
    <tk:content
        :attributes="$attributes->withProps(get_defined_vars(), ['icon' => null, 'title' => null, 'description' => null])
            ->whereDoesntStartWith(['container:', 'clear-search:'])
            ->merge([
                ...TALLKit::isSlot(slot: $icon) ? [] : ['icon:size' => TALLKit::shiftSize(size: $size, move: 3)],
                'icon:class' => 'text-zinc-400 dark:text-zinc-500',
                'description:variant' => 'subtle',
                'title:size' => TALLKit::shiftSize(size: $size),
            ])
            ->classes('flex-col items-center [&_[data-tallkit-heading]]:mx-auto [&_[data-tallkit-heading]]:justify-center [&_[data-tallkit-heading]]:text-center')
        "
        :$size
        :$actions
    >
        {{ $slot }}

        @if ($clearSearch)
            <x-slot:actions>
                {{ $actions }}

                <tk:button
                    :attributes="$attributes->prefixed('clear-search:')->merge([
                        ...$clearSearch,
                        TALLKit::dataKey('refocus') => 'search',
                        TALLKit::dataKey('refocus-search') => $searchName,
                        'current' => false,
                    ])"
                    icon="mdi:close"
                    label="Clear search"
                    :$size
                />
            </x-slot:actions>
        @endif
    </tk:content>
</div>
