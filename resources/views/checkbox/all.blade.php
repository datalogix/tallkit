@props([
    ...TALLKit::fieldProps(),
    'group' => null,
    'label' => 'Mark all',
])
<div
    x-data="checkboxAll({{ Js::from(['group' => $group]) }})"
    {{ TALLKit::dataKey('check-all') }}
    class="contents"
>
    <tk:checkbox
        :attributes="$attributes->withFieldProps(get_defined_vars(), ['iconOn' => null, 'iconOff' => null, 'iconIndeterminate' => null])"
        indeterminate
    />
</div>
