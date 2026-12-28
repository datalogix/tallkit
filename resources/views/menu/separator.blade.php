@props([
    'label' => null,
])
<div {{
    $attributes->prefixed('container:')
        ->withDataKey('menu-separator-container')
        ->classes('-mx-[.4rem] my-[.4rem]', ['h-px' => ! TALLKit::hasContent($label, $slot)])
}}>
    <tk:separator
        :attributes="$attributes->whereDoesntStartWith(['container:'])"
        :$label
    > {{ $slot }} </tk:separator>
</div>
