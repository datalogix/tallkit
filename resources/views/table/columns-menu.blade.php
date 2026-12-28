@props([
    'label' => 'Columns',
    'reset' => null,
])
<tk:menu.group
    :attributes="$attributes->whereDoesntStartWith(['item:', 'reset:'])->withDataKey('table-columns-menu')"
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
