@props([
    'options' => null,
    'data' => null,
])
@php
    $loadable = $attributes->prefixed('loadable:');
    $data ??= html_entity_decode((string) $slot, ENT_QUOTES | ENT_HTML5);
    $decoded = is_string($data) ? json_decode($data, true) : $data;
    // Shown as text until the library colors it, and if it never loads.
    $text = is_string($data) && json_last_error() !== JSON_ERROR_NONE
        ? $data
        : json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
<div
    wire:ignore
    x-data="prettyPrintJson({{ Js::from(['options' => $options]) }})"
    {{
        $loadable->except('silent')
            ->whereDoesntStartWith(['loading:', 'error:', 'empty:'])
            ->withDataKey('loadable')
            ->withDataKey('pretty-print-json')
            ->merge(['data-silent' => (bool) $loadable->get('silent'), 'wire:key' => $attributes->get('wire:key')])
    }}
>
    <pre
        {{
            $attributes->whereDoesntStartWith(['loadable:'])
                ->except('wire:key')
                ->merge(['dir' => 'ltr', 'x-html' => 'render()'])
        }}
    >{{ $attributes->has('x-html') ? '' : $text }}</pre>
</div>
