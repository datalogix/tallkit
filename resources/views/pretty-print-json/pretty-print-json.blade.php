@props([
    'options' => null,
    'data' => null,
])
<tk:loadable
    x-data="prettyPrintJson"
    :attributes="$attributes->prefixed('loadable:')->merge(['wire:key' => $attributes->get('wire:key')])"
>
    <pre
        {{
            $attributes->whereDoesntStartWith(['loadable:'])
                ->except('wire:key')
                ->merge(['dir' => 'ltr', 'x-html' => 'render('.Js::from($data ?? html_entity_decode((string) $slot, ENT_QUOTES | ENT_HTML5)).', '.Js::from($options).')'])
        }}
    ></pre>
</tk:loadable>
