@aware(['paginator'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'icon' => 'mdi:chevron-double-right',
    'tooltip' => 'Last page',
])
@php
    $disabled = $paginator->onLastPage();
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::inLivewire() ? false : 'last'"
    :href="(TALLKit::inLivewire() || $disabled) ? false : $paginator->url($paginator->lastPage())"
    :wire:loading.attr="TALLKit::inLivewire() ? 'disabled' : false"
    action="setPage({{ $paginator->lastPage() }}, '{{ $paginator->getPageName() }}')"
>
    {{ $slot }}
</tk:button>
