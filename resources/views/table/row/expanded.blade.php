<tk:table.row
    :attributes="$attributes->prefixed('row:')->classes('hidden [[data-expanded=open]:not([hidden])+&]:table-row')"
    data-role="row-expanded"
>
    <tk:table.cell :attributes="$attributes->whereDoesntStartWith(['row:'])"> {{ $slot }} </tk:table.cell>
</tk:table.row>
