@aware(['paginator', 'action'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'action' => null,
    'icon' => 'mdi:chevron-double-left',
    'tooltip' => 'First page',
])
@php
    $pageAction = TALLKit::paginationAction($paginator, 1, $action);
    $disabled = $paginator->onFirstPage();
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::inLivewire() ? false : 'first'"
    :href="(TALLKit::inLivewire() || $disabled) ? false : $paginator->url(1)"
    :wire:loading.attr="TALLKit::inLivewire() ? 'disabled' : false"
    :action="$pageAction"
>
    {{ $slot }}
</tk:button>
