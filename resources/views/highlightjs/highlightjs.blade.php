@props([
    'code' => null,
    'language' => null,
])
<tk:loadable
    x-data="highlightjs"
    :attributes="$attributes->prefixed('loadable:')->merge(['wire:key' => $attributes->get('wire:key')])"
>
    <pre dir="ltr"><code
        {{
            $attributes->whereDoesntStartWith(['loadable:'])
                ->except('wire:key')
                ->classes('hljs')
            // The slot as text: the highlighter escapes it again.
                ->merge(['x-html' => 'render('.Js::from($code ?? html_entity_decode((string) $slot, ENT_QUOTES | ENT_HTML5)).', '.Js::from($language).')'])
        }}
    ></code></pre>
</tk:loadable>
