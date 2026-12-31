@props([
    'code' => null,
    'language' => null,
])
@php
    $loadable = $attributes->prefixed('loadable:');
    // The slot as text: Blade escapes it again, and so does the highlighter.
    $text = $code ?? html_entity_decode((string) $slot, ENT_QUOTES | ENT_HTML5);
@endphp
<div
    wire:ignore
    x-data="highlightjs({{ Js::from(['language' => $language]) }})"
    {{
        $loadable->except('silent')
            ->whereDoesntStartWith(['loading:', 'error:', 'empty:'])
            ->withDataKey('loadable')
            ->withDataKey('highlightjs')
            ->merge(['data-silent' => (bool) $loadable->get('silent'), 'wire:key' => $attributes->get('wire:key')])
    }}
>
    <pre dir="ltr"><code
        {{
            $attributes->whereDoesntStartWith(['loadable:'])
                ->except('wire:key')
                ->classes('hljs')
                ->merge(['x-html' => 'render()'])
        }}
    >{{ $text }}</code></pre>
</div>
