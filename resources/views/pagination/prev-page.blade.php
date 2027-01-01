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

    $wireKey = method_exists($paginator, 'getCursorName') && TALLKit::isRenderingLivewire()
        ? 'cursor-'.$paginator->getCursorName().'-'.optional($paginator->previousCursor())->encode()
        : false;

    $pageAction = TALLKit::isRenderingLivewire() ? TALLKit::paginationAction($paginator, 'previous', $action) : false;
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :icon:class="TALLKit::classes('rtl:-scale-x-100', $attributes->get('icon:class'))"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::isRenderingLivewire() ? false : 'prev'"
    :href="(TALLKit::isRenderingLivewire() || $disabled) ? false : $paginator->previousPageUrl()"
    :action="$pageAction"
    :wire:key="$wireKey"
    :wire:loading.attr="TALLKit::isRenderingLivewire() ? 'disabled' : false"
>
    {{ $slot }}
</tk:button>
