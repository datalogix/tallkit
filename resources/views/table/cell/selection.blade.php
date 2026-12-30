<tk:table.cell
    :attributes="$attributes->whereDoesntStartWith(['checkbox:'])->except('align')->classes('p-2! w-8')"
    align="center"
>
    @if (TALLKit::hasContent($slot))
        {{ $slot }}
    @else
        <tk:checkbox
            :attributes="$attributes->prefixed('checkbox:')"
            aria-label="Select row"
            data-role="row-selection"
            size="sm"
        />
    @endif
</tk:table.cell>
