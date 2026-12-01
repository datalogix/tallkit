<tk:table.cell
    :attributes="$attributes->whereDoesntStartWith(['button:'])->except('align')->classes('p-1! w-8')"
    align="center"
>
    @if (! $slot->hasActualContent())
        <tk:button
            :attributes="$attributes->prefixed('button:')"
            :aria-label="__('Row details')"
            data-role="row-expanded"
            aria-expanded="false"
            icon="mdi:chevron-down"
            icon:class="transition-transform group-data-[expanded=open]:rotate-180"
            size="xs"
            variant="subtle"
        />
    @else
        {{ $slot }}
    @endif
</tk:table.cell>
