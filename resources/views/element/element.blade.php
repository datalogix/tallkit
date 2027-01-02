@props([
    'kind' => null,
    'href' => null,
    'external' => null,
    'route' => null,
    'parameters' => null,
    'navigate' => null,
    'action' => null,
    'as' => null,
    'type' => null,
    'exact' => null,
    'matchQuery' => null,
    'current' => null,
    'iconDot' => null,
    'ariaLabel' => null,
    'tooltip' => null,
    'label' => null,
    'icon' => null,
    'prefix' => null,
    'suffix' => null,
    'iconTrailing' => null,
    'info' => null,
    'badge' => null,
    'prepend' => null,
    'append' => null,
    'kbd' => null,
    'confirm' => null,
])
@php
    $as ??= 'span';
    $href ??= TALLKit::routeDetect($route, $parameters, $href);
    $href = TALLKit::safeHref($href);
    // A label shown as content already names the element with what sits next to it (badge, suffix, kbd...): an
    // aria-label would drop those. It names it only when nothing shows it: a label the slot replaced, a tooltip.
    $ariaLabel = $ariaLabel === true || $ariaLabel === null
        ? (in_array($as, ['a', 'button'], true) || $href || $type || $action || $attributes->has('role')
            ? (TALLKit::hasContent($slot) ? TALLKit::stringOr($label) : (TALLKit::hasContent($label) ? null : TALLKit::stringOr($tooltip)))
            : null)
        : $ariaLabel;
    // Translated once: the content, the aria-label and the tooltip's name reuse the result.
    [$label, $ariaLabel] = array_map(fn ($text) => is_string($text) && $text !== '' ? TALLKit::translated(TALLKit::translate($text)) : $text, [$label, $ariaLabel]);
    $currentMatch = $current === null ? TALLKit::currentHrefMatch($href, (bool) $exact, $matchQuery !== false) : null;
    $current ??= TALLKit::isCurrentHref($href, (bool) $exact, $matchQuery !== false);

    if ($href && is_string($action) && $action !== '') {
        TALLKit::debugWarning("a link with an action: the action \"{$action}\" is dropped and the link to href \"{$href}\" kept. Put wire:click on the tag to run an action before following the link.");
    }

    if ($href) {
        $as = 'a';
    } elseif ($type || $action) {
        $as = 'button';
    }

    $external ??= $attributes->get('target') === '_blank';

    $navigable = ! $external && $navigate !== false && ($navigate === true || ! TALLKit::linksToFile($href));

    $isDisabledLink = $as === 'a' && $attributes->isEnabled('disabled');

    // A new tab gets no window.opener and no referrer, also with a rel of the caller's own; an empty rel opts out.
    if ($as === 'a' && in_array($external, [true, '_blank'], true) && is_string($rel = $attributes->get('rel')) && trim($rel) !== '') {
        $tokens = preg_split('/\s+/', trim($rel));
        $missing = array_diff(['noopener', 'noreferrer'], array_map(strtolower(...), $tokens));
        $attributes = $missing ? $attributes->except('rel')->merge(['rel' => implode(' ', [...$tokens, ...$missing])], escape: false) : $attributes;
    }

    if ($isDisabledLink) {
        $attributes = $attributes->except('disabled')->merge(['role' => 'link', 'aria-disabled' => 'true']);
    }

    // confirm: the click asks through tallkit.confirm() before acting, so the action and wire:navigate leave the element.
    if (! $isDisabledLink && ($confirmOptions = TALLKit::confirmOptions($confirm))) {
        $attributes = TALLKit::withConfirm($attributes, $confirmOptions, as: $as, type: $type, action: $action, navigable: $navigable);
        [$action, $navigable] = [null, false];
    }

    // Livewire would mark its wire:navigate links current by their exact path on every page: the link keeps the server's
    // state, and a persisted one follows the URL by the same rule (installCurrentLinkSync).
    $ownsCurrent = $navigable && $as === 'a' && ! $isDisabledLink && $attributes->whereStartsWith('wire:current')->isEmpty();
    $hasIcon = TALLKit::hasContent($icon);
    $iconDotLabel = (is_string($iconDot) || is_int($iconDot)) && mb_strlen((string) $iconDot) <= 3 ? (string) $iconDot : null;
    $hasInfo = TALLKit::hasContent($info);
    $tip = TALLKit::parseTooltip($tooltip, $attributes, name: TALLKit::hasContent($tooltip) ? TALLKit::plainText($ariaLabel ?: null, $label, $slot) : null);
    $newTabHint = $as === 'a' && ! $isDisabledLink && in_array($external, [true, '_blank'], true) ? __('(opens in a new tab)') : null;

    $iconDotText = $hasIcon && $iconDotLabel === null && is_string($iconDot) && trim($iconDot) !== '' ? TALLKit::plainText($iconDot) : null;

    // An aria-label hides the content, the hidden texts with it: the icon dot's text and the hint go into the name.
    if (($newTabHint !== null || $iconDotText !== null) && TALLKit::hasContent($ariaLabel)) {
        $ariaLabel = TALLKit::translated(implode(' ', array_filter([TALLKit::plainText($ariaLabel), $iconDotText, $newTabHint])));
    }
@endphp
{{-- Each part is captured and printed trimmed, joined by one space: the line breaks of this template (and the ones next to Livewire's morph markers) would show under whitespace-pre-line. --}}
@php(ob_start())
@if ($tip['html'])
    <template {{ TALLKit::dataKey('tooltip-content') }}>{!! $tip['html'] !!}</template>
@endif
@php($parts = [ob_get_clean(), (string) ($prepend ?? '')])
@php(ob_start())
@if ($hasIcon && TALLKit::hasContent($iconDot))
    @php(ob_start())
    @if (is_string($icon) && $icon !== '')
        <tk:icon
            :attributes="$attributes->prefixed('icon:')"
            :$icon
        />
    @else
        <tk:element
            :attributes="$attributes->prefixed('icon:')->except('size')"
            :label="$icon"
        />
    @endif
    @php($iconParts = [ob_get_clean()])
    @php(ob_start())
    <tk:element
        :attributes="$attributes->prefixed('icon-dot:')->classes([
            'rounded-full bg-zinc-500 dark:bg-zinc-400 size-2',
            '
                flex items-center justify-center
                text-white tracking-tighter font-bold
                text-[11px] h-4
            ' => $iconDotLabel !== null,
            'w-4' => $iconDotLabel !== null && mb_strlen($iconDotLabel) <= 2,
            // Wider than the dot: it grows toward the icon, so its end stays where a two-character dot ends.
            'w-auto min-w-4 px-0.5 -ms-2.5' => $iconDotLabel !== null && mb_strlen($iconDotLabel) > 2,
        ])"
        :label="$iconDotLabel"
    />
    @php($iconParts[] = '<span class="absolute -top-2">'.trim(ob_get_clean()).'</span>')
    <span {{ $attributes->prefixed('icon-wrapper:')->withDataKey('icon-wrapper')->classes('relative') }}>{!! TALLKit::joinParts(...$iconParts) !!}</span>
@elseif ($hasIcon)
    @if (is_string($icon) && $icon !== '')
        <tk:icon
            :attributes="$attributes->prefixed('icon:')"
            :$icon
        />
    @else
        <tk:element
            :attributes="$attributes->prefixed('icon:')->except('size')"
            :label="$icon"
        />
    @endif
@else
    {{ $iconEmpty ?? '' }}
@endif
@php($parts[] = ob_get_clean())
@php(ob_start())
@if (TALLKit::hasContent($prefix))
    <tk:element
        :attributes="$attributes->prefixed('prefix:')
            ->classes(
                '
                    [:where(&)]:me-auto
                    [:where(&)]:font-medium
                    [:where(&)]:text-xs
                ',
                TALLKit::neutralText(variant: 'subtle', prefix: '[:where(&)]:'),
            )
        "
        :label="$prefix"
    />
@endif
@php($parts[] = ob_get_clean())
@php(ob_start())
@if ($attributes->prefixed('content:')->isNotEmpty() && (TALLKit::hasContent($slot) || TALLKit::hasContent($label)))
    <tk:element
        :attributes="$attributes->prefixed('content:')"
        :$label
    > {{ $slot }} </tk:element>
@elseif (TALLKit::hasContent($slot) || $label === true)
    {{ $slot }}
@elseif (($slotLabel = TALLKit::slotOr($slot, $label)) !== $label)
    {{ $slotLabel }}
@elseif (TALLKit::isSlot(slot: $label))
    {{ $label }}
@elseif ($label instanceof \TALLKit\View\TranslatedText)
    @php($translatedLabel = $label->toHtml())

    {!! str_contains($translatedLabel, "\n") ? nl2br($translatedLabel) : $translatedLabel !!}
@elseif ($label instanceof \Illuminate\Contracts\Support\Htmlable)
    {!! $label->toHtml() !!}
@else
    {!! e(TALLKit::translate($label)) !!}
@endif
@php($parts[] = ob_get_clean())
@php(ob_start())
@if (TALLKit::hasContent($suffix))
    <tk:element
        :attributes="$attributes->prefixed('suffix:')
            ->classes(
                '
                    [:where(&)]:ms-auto
                    [:where(&)]:font-medium
                    [:where(&)]:text-xs
                ',
                TALLKit::neutralText(variant: 'subtle', prefix: '[:where(&)]:'),
            )
        "
        :label="$suffix"
    />
@endif
@php($parts[] = ob_get_clean())
@php(ob_start())
@if ((is_string($iconTrailing) && $iconTrailing !== '') || $hasInfo)
    <tk:icon
        :attributes="TALLKit::attributesMerge($attributes->prefixed('icon-trailing:'), $attributes->prefixed('info:'))
            ->merge($hasInfo && in_array($as, ['a', 'button'], true) ? ['tabindex' => null] : [])"
        :icon="$hasInfo ? 'mdi:help' : $iconTrailing"
        :tooltip="$info"
    />
@elseif (TALLKit::hasContent($iconTrailing))
    <tk:element
        :attributes="$attributes->prefixed('icon-trailing:')->classes('[:where(&)]:ms-auto')"
        :label="$iconTrailing"
    />
@else
    {{ $iconTrailingEmpty ?? '' }}
@endif
@php($parts[] = ob_get_clean())
@php(ob_start())
@if (TALLKit::hasContent($badge))
    <tk:badge
        :attributes="$attributes->prefixed('badge:')->classes('[:where(&)]:ms-auto')"
        :label="$badge"
    />
@endif
@php($parts[] = ob_get_clean())
@php(ob_start())
@if (TALLKit::hasContent($kbd))
    <tk:kbd
        :attributes="$attributes->prefixed('kbd:')->classes('[:where(&)]:ms-auto')"
        :label="$kbd"
    />
@endif
@php($parts[] = ob_get_clean())
{{-- After the label: an icon dot's text the dot can't show, then the new tab hint, read by screen readers only. --}}
@php($parts[] = $iconDotText === null ? '' : '<span class="sr-only">'.e($iconDotText).'</span>')
@php($parts[] = $newTabHint === null ? '' : '<span class="sr-only">'.e($newTabHint).'</span>')
@php($parts[] = (string) ($append ?? ''))
<{{ $as }}
    {{
        $attributes
            ->withDataKey($kind)
            ->withDataKey($kind ? $kind.'-has-icon' : null, $hasIcon)
            ->whereDoesntStartWith(['tooltip:', 'icon-wrapper:', 'icon:', 'icon-dot:', 'content:', 'prefix:', 'suffix:', 'icon-trailing:', 'info:', 'badge:', 'kbd:'])
            ->when($current && $as !== 'p' && $as !== 'span', fn ($attrs) => $attrs->merge([
                'data-current' => true,
                'aria-current' => $current === true ? 'page' : $current,
            ]))
            ->classes([
                '[:where(&)]:justify-center' => $as !== 'p',
                '[:where(&)]:inline-flex [:where(&)]:items-center [:where(&)]:gap-2' => $as !== 'p' || $hasIcon || $hasInfo || TALLKit::hasContent($iconTrailing),
                '[:where(&)]:[overflow-wrap:anywhere]',
            ])
            ->when($as === 'a' && ! $isDisabledLink, fn ($attrs) => $attrs->merge([
                'target' => $external === true ? '_blank' : $external,
                'rel' => in_array($external, [true, '_blank'], true) && ! $attrs->has('rel') ? 'noopener noreferrer' : null,
                'wire:navigate' => $navigable,
                'href' => $href,
            ]))
            ->when($ownsCurrent, fn ($attrs) => $attrs->merge(['wire:current.ignore' => true])->dataKey($currentMatch ? 'current' : null, $currentMatch))
            ->when($as === 'button', fn ($attrs) => $attrs->merge([
                'type' => $type ?? 'button',
                'wire:click' => $action,
            ]))
            ->when(TALLKit::isSlot($label), fn ($attrs) => $attrs->merge($label->attributes->getAttributes()))
            ->when($ariaLabel, fn ($attrs, $value) => $attrs->merge(['aria-label' => $value]))
            ->merge($tip['attributes'])
            ->when($tip['describedBy'], fn ($attrs, $id) => TALLKit::withDescribedBy($attrs, $id))
    }}
{!! '>'.TALLKit::joinParts(...$parts).'</'.e($as).'>' !!}
