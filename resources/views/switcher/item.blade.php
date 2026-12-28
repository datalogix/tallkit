@props([
    'href' => null,
    'current' => null,
    'exact' => null,
    'matchQuery' => null,
])
@php
    // The query is left out by default: a link that keeps the open tab (?tab=...) still marks the current record.
    $current ??= TALLKit::isCurrentHref(TALLKit::safeHref($href), (bool) $exact, ($matchQuery ?? false) !== false);
@endphp
<tk:listbox.item
    :attributes="$attributes->merge(array_filter([
        'href' => $href,
        'icon-trailing' => $current ? 'mdi:check' : null,
        'container:aria-selected' => $current ? 'true' : null,
    ], fn ($value) => $value !== null))"
    :current="$current ? 'page' : false"
>
    {{ $slot }}
</tk:listbox.item>
