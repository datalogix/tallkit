@aware(['paginator', 'action'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'action' => null,
    'icon' => 'mdi:chevron-left',
    'tooltip' => 'Previous page',
])
@php
    $disabled = $paginator->onFirstPage();

    $wireKey = method_exists($paginator, 'getCursorName') && TALLKit::inLivewire()
        ? 'cursor-'.$paginator->getCursorName().'-'.optional($paginator->previousCursor())->encode()
        : false;

    $pageAction = TALLKit::paginationAction($paginator, 'previous', $action);
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::inLivewire() ? false : 'prev'"
    :href="(TALLKit::inLivewire() || $disabled) ? false : $paginator->previousPageUrl()"
    :action="$pageAction"
    :wire:key="$wireKey"
    :wire:loading.attr="TALLKit::inLivewire() ? 'disabled' : false"
>
    {{ $slot }}
</tk:button>
