@props([
    'actions' => null,
])
<tk:table.row
    :attributes="$attributes->prefixed('row:')"
    data-role="no-records"
>
    <tk:table.cell
        :attributes="$attributes->whereDoesntStartWith(['row:', 'empty:'])"
        align="center"
    >
        <tk:empty
            :attributes="$attributes->prefixed('empty:')"
            :title="TALLKit::rendersSlot($slot) ? TALLKit::slotOr($slot, 'No records found') : null"
            :$actions
        />
    </tk:table.cell>
</tk:table.row>
