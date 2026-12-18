@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'scale' => null,
    'variant' => null,
    'color' => null,
    'level' => null,
    'anchor' => false,
])
@php
    $anchorId = null;
    $anchorText = '';

    if ($anchor !== false && $anchor !== null && $anchor !== '' && ($slot->hasActualContent() || TALLKit::hasContent($label))) {
        $anchorText = trim(html_entity_decode(strip_tags((string) ($slot->hasActualContent() ? $slot : (is_string($label) ? e(TALLKit::translate($label)) : $label))), ENT_QUOTES | ENT_HTML5));
        $anchorId = (string) ($attributes->get('id') ?: (is_string($anchor) ? $anchor : Str::slug($anchorText)));
        $anchorId = $anchorId !== '' ? $anchorId : null;
    }

    // The suffix goes inside a block with the text, so a heading that wraps keeps it after the last word instead of at the far end.
    $inlineSuffix = TALLKit::hasContent($suffix) && ($slot->hasActualContent() || TALLKit::hasContent($label));
@endphp
<tk:element.wrapper
    kind="heading"
    :as="in_array((int) $level, [1, 2, 3, 4, 5, 6], true) ? 'h'.(int) $level : 'p'"
    :attributes="$attributes->withElementProps(get_defined_vars())
        ->whereDoesntStartWith('anchor:')
        ->merge($anchorId !== null ? ['id' => $anchorId] : [])
        ->when($inlineSuffix, fn ($attrs) => $attrs->except(['suffix', 'content:class'])->whereDoesntStartWith('suffix:')->merge([
            ...$attrs->prefixed('suffix:', keepPrefix: 'content:suffix:')->getAttributes(),
            'content:suffix' => $attrs->get('suffix'),
            'content:class' => trim('[:where(&)]:block '.$attrs->get('content:class')),
            'content:suffix:class' => trim('[:where(&)]:whitespace-nowrap [:where(&)]:align-middle '.$attrs->get('suffix:class')),
        ], escape: false))
        ->classes(
            TALLKit::fontSize(size: $size, mode: $scale ?? 'largest', weight: true),
            '[:where(&)]:w-fit [:where(&)]:justify-start [:where(&)]:text-start [&:has(+[data-tallkit-text])]:mb-2 [[data-tallkit-text]+&]:mt-2',
            TALLKit::text(color: $color) ?? match ($variant) {
                'none' => '',
                'accent' => 'text-[var(--color-accent-content)]',
                'strong' => TALLKit::neutralText(variant: 'emphasis', prefix: '[:where(&)]:'),
                'subtle' => TALLKit::neutralText(variant: 'subtle', prefix: '[:where(&)]:'),
                default => TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:'),
            },
            ['group/heading [:where(&)]:scroll-mt-24' => $anchorId !== null],
        )"
>
    {{ $slot }}

    @if ($anchorId !== null)
        <x-slot:append>
            {{ $append ?? '' }}
            <a
                {{
                    $attributes->prefixed('anchor:')
                        ->merge([
                            'href' => '#'.$anchorId,
                            'aria-label' => __('Link to this section: :text', ['text' => $anchorText]),
                        ])
                        ->classes('
                    [:where(&)]:font-normal
                    [:where(&)]:no-underline
                    [:where(&)]:opacity-0
                    [:where(&)]:transition-opacity
                    group-hover/heading:opacity-100
                    focus-visible:opacity-100
                    [:where(&)]:text-zinc-400
                    [:where(&)]:hover:text-zinc-600
                    dark:[:where(&)]:text-zinc-500
                    dark:[:where(&)]:hover:text-zinc-300
                    ')
                }}
            >#</a>
        </x-slot:append>
    @endif
</tk:element.wrapper>
