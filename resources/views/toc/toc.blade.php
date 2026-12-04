@props([
    'target' => null,
    'levels' => null,
    'label' => null,
    'size' => null,
])
@php
    $levels = collect(is_string($levels) ? explode(',', $levels) : ($levels ?? [2, 3]))
        ->map(fn ($level) => (int) ltrim(trim((string) $level), 'hH'))
        ->filter(fn ($level) => $level >= 1 && $level <= 6)
        ->unique()
        ->sort()
        ->values()
        ->all() ?: [2, 3];
    $text = TALLKit::hasContent($label) ? TALLKit::translate($label) : __('On this page');
    $labelId = ($attributes->get('id') ?? TALLKit::stableId('toc')).'-label';
@endphp
{{-- Hidden until the script finds headings, so a page without them shows no empty box. --}}
<nav
    wire:ignore.self
    x-data="toc({{ Js::from(['target' => TALLKit::hasContent($target) ? $target : 'main', 'levels' => $levels]) }})"
    x-bind:hidden="! items.length"
    hidden
    {{
        $attributes
            ->dataKey('toc')
            ->whereDoesntStartWith(['heading:', 'list:', 'item:'])
            ->merge($label === false ? ['aria-label' => $text] : ['aria-labelledby' => $labelId])
            ->classes('flex flex-col', TALLKit::gap(size: $size), TALLKit::fontSize(size: $size), TALLKit::neutralText(variant: 'subtle'))
    }}
>
    @if ($label !== false)
        <tk:heading
            :attributes="$attributes->prefixed('heading:')->classes('leading-none')"
            :id="$labelId"
            :size="$size"
            scale="default"
            :label="$text"
        />
    @endif

    {{-- The links are built by the script from the headings of the target: Livewire leaves them alone. --}}
    <ul
        wire:ignore
        {{ $attributes->prefixed('list:')->classes('flex flex-col') }}
    >
        <template
            x-for="item in items"
            x-bind:key="item.id"
        >
            <li>
                <a
                    x-bind:href="'#' + item.id"
                    x-bind:data-level="item.level"
                    x-bind:style="'--tallkit-toc-depth: ' + item.depth"
                    x-bind:aria-current="current === item.id ? 'location' : null"
                    x-bind:data-current="current === item.id || null"
                    x-on:click="go($event, item.id)"
                    x-text="item.label"
                    {{
                        $attributes->prefixed('item:')->classes(
                            '
                                block truncate rounded-sm transition-colors
                                ps-[calc(var(--tallkit-toc-depth,0)*1em)]
                                data-current:font-medium
                            ',
                            TALLKit::paddingBlock(size: $size),
                            TALLKit::neutralText(variant: 'strong', prefix: 'hover:'),
                            TALLKit::neutralText(variant: 'strong', prefix: 'data-current:'),
                        )
                    }}
                ></a>
            </li>
        </template>
    </ul>
</nav>
