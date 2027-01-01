@aware(['animation'])
@props([
    'items' => null,
    'size' => null,
    'keepOpen' => null,
    'animation' => null,
])
@php
    // Content around the items is not part of the menu: only items may sit in role="menu".
    $wrapped = TALLKit::hasContent($prepend ?? null) || TALLKit::hasContent($append ?? null);
    $separators = '
        [&>[data-tallkit-menu-separator-container]:first-child]:hidden
        [&>[data-tallkit-menu-separator-container]:last-child]:hidden
        [&_[data-tallkit-menu-separator-container]:has(+[data-tallkit-menu-separator-container])]:hidden
    ';
@endphp
<tk:popover
    x-data="menu"
    :role="$wrapped ? null : 'menu'"
    :$size
    :$keepOpen
    :$animation
    {{
        $attributes
            ->withDataKey('menu')
            ->whereDoesntStartWith(['item:', 'separator:'])
            ->when($wrapped, fn ($attrs) => $attrs->except(['aria-label', 'aria-labelledby']))
            ->classes($separators, '[:where(&)]:max-w-[min(24rem,calc(100vw-1rem))]')
    }}
>
    @if ($wrapped)
        {{ $prepend ?? '' }}

        <div
            {{ $attributes->only(['aria-label', 'aria-labelledby'])->translateAriaLabel()->classes($separators) }}
            role="menu"
        >
    @endif

    @foreach (collect($items) as $item)
        @if ($item)
            <tk:menu.item
                :attributes="TALLKit::attributesMerge($attributes->prefixed('item:'), TALLKit::attributesFromItem($item))->except('separator')"
                :$size
            />
        @endif

        @if (empty($item) || data_get($item, 'separator') === true)
            <tk:menu.separator :attributes="$attributes->prefixed('separator:')" />
        @endif
    @endforeach

    {{ $slot }}

    @if ($wrapped)
        </div>

        {{ $append ?? '' }}
    @endif
</tk:popover>
