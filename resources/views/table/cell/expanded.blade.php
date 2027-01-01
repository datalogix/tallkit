<tk:table.cell
    :attributes="$attributes->whereDoesntStartWith(['button:'])->except('align')->classes('p-1! w-8')"
    align="center"
>
    @if (! TALLKit::hasContent($slot))
        {{ ($slotMarkers = TALLKit::fragmentMarkers($slot))[0] }}
        <tk:button
            :attributes="$attributes->prefixed('button:')"
            aria-label="Row details"
            data-role="row-expanded"
            aria-expanded="false"
            icon="mdi:chevron-down"
            icon:class="transition-transform group-data-[expanded=open]:rotate-180"
            size="xs"
            variant="subtle"
        />
        {{ $slotMarkers[1] }}
    @else
        {{ $slot }}
    @endif
</tk:table.cell>
