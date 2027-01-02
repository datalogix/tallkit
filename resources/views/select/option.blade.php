@props([
    'label' => null,
    'value' => null,
    'selected' => null,
])
<option
    {{ $attributes->classes('truncate') }}
    @selected($selected)
    @isset($value) value="{{ $value }}" @endisset
>
    @if (TALLKit::hasContent($slot))
        {{ $slot }}
    @else
        {{ ($slotMarkers = TALLKit::fragmentMarkers($slot))[0] }}
        @if (is_array($label) || (is_object($label) && ! $label instanceof \Illuminate\Contracts\Support\Htmlable))
            @json($label)
        @else
            {{ TALLKit::plainText($label) }}
        @endif
        {{ $slotMarkers[1] }}
    @endif
</option>
