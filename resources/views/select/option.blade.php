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
    @if ($slot->hasActualContent())
        {{ $slot }}
    @elseif (is_array($label) || is_object($label))
        @json($label)
    @else
        {{ TALLKit::translate($label) }}
    @endif
</option>
