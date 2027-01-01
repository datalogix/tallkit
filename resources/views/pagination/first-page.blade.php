@aware(['paginator', 'action'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'action' => null,
    'icon' => 'mdi:chevron-double-left',
    'tooltip' => 'First page',
])
@php
    $pageAction = TALLKit::isRenderingLivewire() ? TALLKit::paginationAction($paginator, 1, $action) : false;
    $disabled = $paginator->onFirstPage();
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :icon:class="TALLKit::classes('rtl:-scale-x-100', $attributes->get('icon:class'))"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::isRenderingLivewire() ? false : 'first'"
    :href="(TALLKit::isRenderingLivewire() || $disabled) ? false : $paginator->url(1)"
    :wire:loading.attr="TALLKit::isRenderingLivewire() ? 'disabled' : false"
    :action="$pageAction"
>
    {{ $slot }}
</tk:button>
