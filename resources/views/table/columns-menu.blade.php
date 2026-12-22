@props([
    'label' => 'Columns',
    'reset' => null,
])
{{-- Inside tk:table (its toolbar or bulk-actions slot): the items come from the table's columns the user can hide, in their current order. --}}
<tk:menu.group
    :attributes="$attributes->whereDoesntStartWith(['item:', 'reset:'])->dataKey('table-columns-menu')"
    :label="$label === false ? null : $label"
>
    <template
        x-for="column in columnsMenu()"
        x-bind:key="column.name"
    >
        <tk:menu.checkbox
            :attributes="$attributes->prefixed('item:')"
            x-model="columnVisibility[column.name]"
            keep-open
        >
            <span x-text="column.label"></span>
        </tk:menu.checkbox>
    </template>

    @if ($reset !== false)
        <tk:menu.separator />

        <tk:menu.item
            :attributes="$attributes->prefixed('reset:')"
            icon="mdi:refresh"
            label="Reset columns"
            x-on:click="columnReset()"
        />
    @endif
</tk:menu.group>
