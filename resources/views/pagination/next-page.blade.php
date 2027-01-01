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

    $wireKey = method_exists($paginator, 'getCursorName') && TALLKit::isRenderingLivewire()
        ? 'cursor-'.$paginator->getCursorName().'-'.optional($paginator->nextCursor())->encode()
        : false;

    $pageAction = TALLKit::isRenderingLivewire() ? TALLKit::paginationAction($paginator, 'next', $action) : false;
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :icon:class="TALLKit::classes('rtl:-scale-x-100', $attributes->get('icon:class'))"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::isRenderingLivewire() ? false : 'next'"
    :href="(TALLKit::isRenderingLivewire() || $disabled) ? false : $paginator->nextPageUrl()"
    :action="$pageAction"
    :wire:key="$wireKey"
    :wire:loading.attr="TALLKit::isRenderingLivewire() ? 'disabled' : false"
>
    {{ $slot }}
</tk:button>
