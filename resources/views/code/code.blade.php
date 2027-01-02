@props([
    'code' => null,
    'language' => null,
    'title' => null,
    'copyable' => false,
    'maxLines' => null,
    'highlight' => true,
])
@php
    // The slot is the code as text, as in tk:highlightjs: its HTML entities are decoded.
    $text = rtrim($code ?? html_entity_decode((string) $slot, ENT_QUOTES | ENT_HTML5), "\n");
    $lines = substr_count($text, "\n") + 1;
    $collapsed = is_numeric($maxLines) && $lines > (int) $maxLines;
    $bodyId = TALLKit::stableId('code');
    $hasHeader = TALLKit::hasContent($title) || $copyable || TALLKit::hasContent($actions ?? null);
@endphp
<figure
    {{
        $attributes
            ->withDataKey('code')
            ->whereDoesntStartWith(['header:', 'title:', 'copy:', 'body:', 'highlight:', 'expand:'])
            ->classes(
                '
                    [:where(&)]:m-0 overflow-hidden rounded-lg
                    [:where(&)]:ring-1 [:where(&)]:ring-zinc-950/10 dark:[:where(&)]:ring-white/10
                    [:where(&)]:bg-zinc-50 dark:[:where(&)]:bg-zinc-950
                ',
            )
    }}
>
    @if ($hasHeader)
        <figcaption {{
            $attributes->prefixed('header:')
                ->withDataKey('code-header')
                ->classes('flex min-h-10 items-center gap-2 border-b border-zinc-950/5 py-1 ps-4 pe-1.5 dark:border-white/5')
        }}>
            @if (TALLKit::hasContent($title))
                <span
                    {{
                        $attributes->prefixed('title:')->classes(
                            'min-w-0 truncate font-mono text-xs',
                            TALLKit::neutralText(variant: 'subtle'),
                        )
                    }}
                >{{ TALLKit::translate($title) }}</span>
            @endif

            <div class="ms-auto flex items-center">
                {{ $actions ?? '' }}

                @if ($copyable)
                    <tk:copyable
                        :attributes="$attributes->prefixed('copy:')"
                        :content="$text"
                        :label="is_string($copyable) ? $copyable : null"
                        size="xs"
                    />
                @endif
            </div>
        </figcaption>
    @endif

    <div
        @if ($collapsed) x-data="{ expanded: false }" @endif
        {{ $attributes->prefixed('body:')->classes('relative') }}
    >
        <div
            id="{{ $bodyId }}"
            @class([
                'overflow-hidden text-[0.8125rem] leading-6 [font-variant-ligatures:none]',
                '[&_pre]:m-0 [&_pre]:overflow-x-auto [&_pre]:px-4 [&_pre]:py-3',
                '[&_.hljs]:overflow-visible! [&_.hljs]:bg-transparent! [&_.hljs]:p-0!',
                'outline-none' => $collapsed,
            ])
            @if ($collapsed)
                {{-- Focusable so the focus has somewhere to go when the Expand button hides. --}}
                tabindex="-1"
                style="max-height: calc({{ (int) $maxLines }} * 1.5rem + 1.5rem)"
                x-bind:style="expanded ? { maxHeight: 'none' } : {}"
            @endif
        >
            @if ($highlight)
                <tk:highlightjs
                    :attributes="$attributes->prefixed('highlight:')"
                    :code="$text"
                    :$language
                    :label="$title"
                />
            @else
                <pre
                    dir="ltr"
                    x-data="scrollable({{ Js::from(['label' => TALLKit::plainText($title) ?: __('Code')]) }})"
                ><code {{ $attributes->prefixed('highlight:') }}>{{ $text }}</code></pre>
            @endif
        </div>

        @if ($collapsed)
            <div
                x-show="! expanded"
                {{
                    $attributes->prefixed('expand:')->classes('
                    absolute inset-x-0 bottom-0 flex justify-center pt-10 pb-3
                    bg-linear-to-t from-zinc-50 via-zinc-50/90 to-transparent
                    dark:from-zinc-950 dark:via-zinc-950/90
                    ')
                }}
            >
                <tk:button
                    size="xs"
                    variant="outline"
                    icon="mdi:unfold-more-horizontal"
                    label="Expand"
                    aria-controls="{{ $bodyId }}"
                    x-bind:aria-expanded="expanded"
                    x-on:click="expanded = true; $nextTick(() => document.getElementById({{ Js::from($bodyId) }})?.focus({ preventScroll: true }))"
                />
            </div>
        @endif
    </div>
</figure>
