@props([
    'items' => null,
    'max' => null,
    'size' => null,
    'color' => null,
])
@php
    $items = collect($items)->values();
    $remaining = $max !== null ? max(0, $items->count() - (int) $max) : 0;
@endphp
<span {{ $attributes->whereDoesntStartWith(['badge:', 'more:'])->classes('inline-flex flex-wrap items-center gap-1') }}>
    @foreach ($max !== null ? $items->take((int) $max) : $items as $item)
        {{-- Slot text: data, not a label, so it isn't translated. --}}
        <tk:badge
            :attributes="$attributes->prefixed('badge:')"
            :$size
            :$color
        > {{ $item }} </tk:badge>
    @endforeach

    @if ($remaining > 0)
        <tk:badge
            :attributes="$attributes->prefixed('more:')"
            :$size
            :$color
        >
            <span aria-hidden="true">+{{ $remaining }}</span>
            <span class="sr-only">{{ __(':count more', ['count' => $remaining]) }}</span>
        </tk:badge>
    @endif

    {{ $slot }}
</span>
