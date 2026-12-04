@aware(['paginator'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'icon' => 'mdi:chevron-right',
    'tooltip' => 'Next page',
])
@php
    $disabled = ! $paginator->hasMorePages();

    $wireKey = method_exists($paginator, 'getCursorName') && TALLKit::inLivewire()
        ? 'cursor-'.$paginator->getCursorName().'-'.optional($paginator->nextCursor())->encode()
        : false;

    $action = method_exists($paginator, 'getCursorName')
        ? "setPage('{$paginator->nextCursor()?->encode()}','{$paginator->getCursorName()}')"
        : "nextPage('{$paginator->getPageName()}')";
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::inLivewire() ? false : 'next'"
    :href="(TALLKit::inLivewire() || $disabled) ? false : $paginator->nextPageUrl()"
    :action="$action"
    :wire:key="$wireKey"
    :wire:loading.attr="TALLKit::inLivewire() ? 'disabled' : false"
>
    {{ $slot }}
</tk:button>
