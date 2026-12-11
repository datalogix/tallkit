@aware(['paginator', 'action'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'action' => null,
    'icon' => 'mdi:chevron-right',
    'tooltip' => 'Next page',
])
@php
    $disabled = ! $paginator->hasMorePages();

    $wireKey = method_exists($paginator, 'getCursorName') && TALLKit::inLivewire()
        ? 'cursor-'.$paginator->getCursorName().'-'.optional($paginator->nextCursor())->encode()
        : false;

    $pageAction = TALLKit::paginationAction($paginator, 'next', $action);
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::inLivewire() ? false : 'next'"
    :href="(TALLKit::inLivewire() || $disabled) ? false : $paginator->nextPageUrl()"
    :action="$pageAction"
    :wire:key="$wireKey"
    :wire:loading.attr="TALLKit::inLivewire() ? 'disabled' : false"
>
    {{ $slot }}
</tk:button>
