@aware(['paginator', 'action'])
@props(['paginator', 'page' => 1, 'action' => null])
@php
    $pageAction = TALLKit::isRenderingLivewire() ? TALLKit::paginationAction($paginator, $page, $action) : false;
    $isCurrent = $paginator->currentPage() === $page;
@endphp
<tk:button
    :$attributes
    :aria-current="$isCurrent ? 'page' : false"
    :data-current="$isCurrent ? true : false"
    :tooltip="$isCurrent ? false : TALLKit::translated(__('Go to page :page', ['page' => $page]))"
    :disabled="$isCurrent"
    :href="(TALLKit::isRenderingLivewire() || $isCurrent) ? false : $paginator->url($page)"
    :wire:loading.attr="TALLKit::isRenderingLivewire() ? 'disabled' : false"
    :label="$page"
    :action="$pageAction"
>
    {{ $slot }}
</tk:button>
