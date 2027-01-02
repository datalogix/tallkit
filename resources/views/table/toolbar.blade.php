@props([
    'searchable' => null,
    'search' => null,
    'filters' => null,
    'actions' => null,
    'active' => null,
    'clearable' => null,
    'clearAction' => null,
    'collapsible' => true,
    'open' => null,
])
@php
    $searchName = is_string($searchable) && $searchable !== '' ? $searchable : 'search';
    $searchState = $searchable && ! TALLKit::hasContent($search) ? TALLKit::tableSearch($searchName) : null;
    $hasFilters = TALLKit::hasContent($filters);
    // collapsible="false" and open="false" written as text are off too.
    $collapsed = $hasFilters && ($collapsible === null || TALLKit::isAttributeEnabled($collapsible));
    $open = TALLKit::isAttributeEnabled($open);
    // An array names each active filter (its property or query parameter) with the text of its badge.
    $activeFilters = is_iterable($active) ? collect($active)->filter(fn ($label) => TALLKit::hasContent($label)) : null;
    $activeCount = $activeFilters?->count() ?? (is_numeric($active) ? (int) $active : null);
    // A Livewire method in `clearable` is the old form of `clear-action`.
    $clearAction ??= TALLKit::clearableLabel($clearable);
    // Without an active count the clear button is always there: nothing says whether a filter is on.
    $showClear = (TALLKit::clearableEnabled($clearable) || $clearAction !== null) && ($activeCount === null || $activeCount > 0 || ($searchState['value'] ?? '') !== '');
    $filtersId = $collapsed ? TALLKit::stableId('table-filters') : null;
@endphp
<div {{
    $attributes->withDataKey('table-toolbar')
        ->whereDoesntStartWith(['search:', 'search-form:', 'filters:', 'filters-button:', 'clear:', 'actions:', 'start:', 'active:', 'active-filter:'])
        ->classes('flex flex-col gap-4')
        ->merge($collapsed ? ['x-data' => '{ filtersOpen: '.Js::from($open).' }'] : [], escape: false)
        ->merge($searchState ? [TALLKit::dataKey('table-toolbar-search') => $searchName] : [])
}}>
    <div class="flex flex-wrap items-end gap-2 sm:flex-nowrap">
        @if (TALLKit::hasContent($search) || $searchState || ($hasFilters && ! $collapsed))
            <div {{ $attributes->prefixed('start:')->classes('flex w-full min-w-0 flex-wrap items-end gap-2 sm:w-auto sm:flex-1 sm:gap-4') }}>
                @if (TALLKit::hasContent($search))
                    <div
                        class="contents"
                        {{ TALLKit::dataKey('table-toolbar-search-slot') }}
                    >{{ $search }}</div>
                @elseif ($searchState)
                    @if ($searchState['model'] === null)
                        <form
                            {{ $attributes->prefixed('search-form:')->classes('w-full sm:max-w-xs') }}
                            method="GET"
                            action="{{ $searchState['action'] }}"
                            role="search"
                        >
                            @foreach ($searchState['fields'] as $fieldName => $fieldValue)
                                <input
                                    type="hidden"
                                    name="{{ $fieldName }}"
                                    value="{{ $fieldValue }}"
                                />
                            @endforeach

                            <tk:input
                                :attributes="$attributes->prefixed('search:')"
                                type="search"
                                :name="$searchName"
                                :value="$searchState['value']"
                                icon="mdi:search"
                                placeholder="Search..."
                                aria-label="Search"
                                :label="false"
                                :old="false"
                            />
                        </form>
                    @else
                        <div
                            {{ $attributes->prefixed('search-form:')->classes('w-full sm:max-w-xs') }}
                            role="search"
                        >
                            <tk:input
                                :attributes="$attributes->prefixed('search:')->merge(['wire:model.live.debounce.300ms' => $searchState['model']])"
                                type="search"
                                icon="mdi:search"
                                placeholder="Search..."
                                aria-label="Search"
                                :label="false"
                            />
                        </div>
                    @endif
                @endif

                @if ($hasFilters && ! $collapsed)
                    {{ $filters }}
                @endif
            </div>
        @endif

        @if ($collapsed || $showClear || TALLKit::hasContent($actions))
            <div {{ $attributes->prefixed('actions:')->classes('ms-auto flex shrink-0 flex-wrap items-end gap-2') }}>
                @if ($collapsed)
                    <tk:button
                        :attributes="$attributes->prefixed('filters-button:')->withDataKey('table-toolbar-filters')"
                        icon="mdi:filter-variant"
                        :label="$activeCount > 0 ? TALLKit::translated(__('Filters (:count)', ['count' => TALLKit::formatNumber($activeCount)])) : 'Filters'"
                        :aria-controls="$filtersId"
                        x-bind:aria-expanded="filtersOpen ? 'true' : 'false'"
                        x-on:click="filtersOpen = ! filtersOpen"
                    />
                @endif

                @if ($showClear)
                    <tk:button
                        :attributes="$attributes->prefixed('clear:')
                            ->merge($clearAction !== null ? ['wire:click' => $clearAction] : ['href' => TALLKit::tableClearHref()])
                            ->merge([TALLKit::dataKey('refocus') => 'clear'])"
                        icon="mdi:filter-remove-outline"
                        tooltip="Clear filters"
                        :current="false"
                    />
                @endif

                {{ $actions }}
            </div>
        @endif
    </div>

    @if ($collapsed)
        <div
            {{ $attributes->prefixed('filters:')->classes('flex flex-wrap items-end gap-4') }}
            id="{{ $filtersId }}"
            x-show="filtersOpen"
            @if (! $open) x-cloak @endif
        >
            {{ $filters }}
        </div>
    @endif

    @if ($activeFilters?->isNotEmpty())
        <div {{ $attributes->prefixed('active:')->classes('flex flex-wrap items-center gap-2') }}>
            {{-- A filter holding many values gives a value => label map, or a list of enum cases: one badge for each. --}}
            @foreach (TALLKit::tableFilterBadges($activeFilters) as [$filterName, $filterValue, $filterLabel])
                @php
                    $removal = TALLKit::tableFilterRemoval($filterName, $filterValue);
                    // Keyed: the badge the user closed is hidden at once, and the morph must not pass that on to another one.
                @endphp
                <tk:badge
                    :attributes="$attributes->prefixed('active-filter:')
                        ->merge(['wire:key' => 'tallkit-active-filter-'.$filterName.($filterValue === null ? '' : '-'.$filterValue)])
                        ->merge(collect($removal)->mapWithKeys(fn ($value, $key) => ['close:'.$key => $value])->all())
                        ->merge(['close:'.TALLKit::dataKey('refocus') => 'filter', 'close:current' => false])
                        ->merge(isset($removal['href']) ? ['x-on:dismissed' => 'window.location.assign('.Js::from($removal['href']).')'] : [])"
                    closable
                >
                    {{ $filterLabel }}
                </tk:badge>
            @endforeach
        </div>
    @endif
</div>
