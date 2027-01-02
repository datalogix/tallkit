<tk:table.column
    :attributes="$attributes->whereDoesntStartWith(['checkbox:'])->except(['sortable', 'align'])->classes('p-2! w-8')"
    :sortable="false"
    align="center"
>
    @if (TALLKit::hasContent($slot))
        {{ $slot }}
    @else
        {{ ($slotMarkers = TALLKit::fragmentMarkers($slot))[0] }}
        <tk:checkbox
            :attributes="$attributes->prefixed('checkbox:')"
            aria-label="Select all rows"
            x-model="selectAllChecked"
            x-on:change="toggleAll"
            indeterminate
            x-effect="$el.indeterminate = selectedIds.length > 0 && ! selectAllChecked"
            :label="false"
            size="sm"
        />
        {{ $slotMarkers[1] }}
    @endif
</tk:table.column>
