@props([
    'code' => null,
    'language' => null,
    'label' => null,
])
@php
    $loadable = $attributes->prefixed('loadable:');
    // The slot as text: Blade escapes it again, and so does the highlighter.
    $text = $code ?? html_entity_decode((string) $slot, ENT_QUOTES | ENT_HTML5);
    // The spinner and the error box of tk:loadable, only when asked for through their prefixes: by default the plain
    // text shows at once and stays when the library cannot load.
    $loading = $loadable->whereStartsWith('loading:')->isNotEmpty();
    $error = $loadable->whereStartsWith('error:')->isNotEmpty();
@endphp
<div
    wire:ignore
    x-data="highlightjs({{ Js::from(['language' => $language, 'label' => TALLKit::plainText($label) ?: __('Code')]) }})"
    {{
        $loadable->except('silent')
            ->whereDoesntStartWith(['loading:', 'error:', 'empty:'])
            ->withDataKey('loadable')
            ->withDataKey('highlightjs')
            ->merge(['data-silent' => (bool) $loadable->get('silent'), 'wire:key' => $attributes->get('wire:key')])
    }}
>
    @if ($loading)
        <template x-if="isLoading()">
            <tk:loading :attributes="$loadable->prefixed('loading:')" />
        </template>
    @endif

    @if ($error)
        <template x-if="isError()">
            <tk:error :attributes="$loadable->prefixed('error:')">
                <span x-text="error?.message ?? error"></span>
            </tk:error>
        </template>
    @endif

    <pre
        dir="ltr"
        @if ($loading) x-show="! isLoading()" @endif
    ><code
        {{
            $attributes->whereDoesntStartWith(['loadable:'])
                ->except('wire:key')
                ->classes('hljs')
                ->merge(['x-html' => 'render()'])
        }}
    >{{ $text }}</code></pre>
</div>
