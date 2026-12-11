@aware(['paginator', 'action'])
@props([
    ...TALLKit::elementProps(),
    'paginator',
    'action' => null,
    'icon' => 'mdi:chevron-double-right',
    'tooltip' => 'Last page',
])
@php
    $pageAction = TALLKit::paginationAction($paginator, $paginator->lastPage(), $action);
    $disabled = $paginator->onLastPage();
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars(), ['tooltip' => null])"
    :aria-disabled="$disabled ? 'true' : false"
    :disabled="$disabled"
    :rel="TALLKit::inLivewire() ? false : 'last'"
    :href="(TALLKit::inLivewire() || $disabled) ? false : $paginator->url($paginator->lastPage())"
    :wire:loading.attr="TALLKit::inLivewire() ? 'disabled' : false"
    :action="$pageAction"
>
    {{ $slot }}
</tk:button>
