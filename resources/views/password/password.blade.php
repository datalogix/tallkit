@props([])
<tk:input
    :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())->except('type')"
    placeholder
    type="password"
    :name="$attributes->whereStartsWith(['wire:model', 'x-model'])->first() ?? 'password'"
    autocomplete="current-password"
/>
