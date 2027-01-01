@aware(['paginator', 'action'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'action' => null,
    'icon' => 'mdi:chevron-double-right',
    'tooltip' => 'Last page',
])
@php
    $pageAction = TALLKit::isRenderingLivewire() ? TALLKit::paginationAction($paginator, $paginator->lastPage(), $action) : false;
    $disabled = $paginator->onLastPage();
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :icon:class="TALLKit::classes('rtl:-scale-x-100', $attributes->get('icon:class'))"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::isRenderingLivewire() ? false : 'last'"
    :href="(TALLKit::isRenderingLivewire() || $disabled) ? false : $paginator->url($paginator->lastPage())"
    :wire:loading.attr="TALLKit::isRenderingLivewire() ? 'disabled' : false"
    :action="$pageAction"
>
    {{ $slot }}
</tk:button>
