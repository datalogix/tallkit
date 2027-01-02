<tk:table.cell
    :attributes="$attributes->whereDoesntStartWith(['checkbox:'])->except('align')->classes('p-2! w-8')"
    align="center"
>
    @if (TALLKit::hasContent($slot))
        {{ $slot }}
    @else
        {{ ($slotMarkers = TALLKit::fragmentMarkers($slot))[0] }}
        <tk:checkbox
            :attributes="$attributes->prefixed('checkbox:')"
            aria-label="Select row"
            data-role="row-selection"
            size="sm"
        />
        {{ $slotMarkers[1] }}
    @endif
</tk:table.cell>
