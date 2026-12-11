@aware(['paginator', 'action'])
@props([
    'paginator',
    'action' => null,
    'size' => null,
])
@php
    $lastPage = $paginator->lastPage();
    // The typed number, kept between the first and the last page.
    $page = 'Math.min(Math.max(parseInt($el.value, 10) || 1, 1), '.$lastPage.')';
    $goTo = TALLKit::inLivewire()
        ? '$wire.'.TALLKit::paginationAction($paginator, 'page', $action)
        : '(url => { url.searchParams.set('.Js::from($paginator->getPageName()).', page); window.location.href = url.href })(new URL('.Js::from($paginator->url(1)).', window.location.href))';
    // One sentence to translate, the field in place of :page: a language can put it anywhere.
    [$before, $after] = array_pad(explode(':page', __('Page :page of :last', ['last' => TALLKit::formatNumber($lastPage)]), 2), 2, '');
@endphp
{{-- Keyed by the page: a typed value would stay on the field after the buttons went to another page. --}}
<div
    class="flex items-center gap-2 whitespace-nowrap"
    x-data
    wire:key="{{ $paginator->getPageName() }}-jump-{{ $paginator->currentPage() }}"
>
    @if (trim($before) !== '')
        <tk:text
            :class="TALLKit::classes(TALLKit::neutralText())"
            :$size
        >{{ trim($before) }}</tk:text>
    @endif

    {{-- Sent on change (Enter, blur, the arrows), not while typing: an emptied field would go to the first page. --}}
    <tk:input
        :attributes="$attributes->classes('w-16')"
        type="number"
        min="1"
        :max="$lastPage"
        :value="$paginator->currentPage()"
        :label="false"
        :aria-label="__('Page')"
        :x-on:change="'const page = '.$page.'; $el.value = page; '.$goTo"
        :$size
    />

    @if (trim($after) !== '')
        <tk:text
            :class="TALLKit::classes(TALLKit::neutralText())"
            :$size
        >{{ trim($after) }}</tk:text>
    @endif
</div>
