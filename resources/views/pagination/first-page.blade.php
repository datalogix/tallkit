@aware(['paginator'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'icon' => 'mdi:chevron-double-left',
    'tooltip' => 'First page',
])
@php
    $disabled = $paginator->onFirstPage();
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::inLivewire() ? false : 'first'"
    :href="(TALLKit::inLivewire() || $disabled) ? false : $paginator->url(1)"
    :wire:loading.attr="TALLKit::inLivewire() ? 'disabled' : false"
    action="setPage(1, '{{ $paginator->getPageName() }}')"
>
    {{ $slot }}
</tk:button>
