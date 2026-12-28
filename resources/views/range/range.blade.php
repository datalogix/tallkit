@props([
    'label' => null,
    'description' => null,
    'size' => null,
    'type' => null,
    'name' => null,
    'value' => null,
    'fromLabel' => null,
    'toLabel' => null,
])
@php
    $wireModelKey = array_key_first($attributes->whereStartsWith('wire:model')->getAttributes());
    $xModelKey = array_key_first($attributes->whereStartsWith('x-model')->getAttributes());
    $model = $wireModelKey ? $attributes->get($wireModelKey) : ($xModelKey ? $attributes->get($xModelKey) : null);
    $value = is_array($value) ? $value : [];
    $inputAttributes = $attributes->whereDoesntStartWith(['wire:model', 'x-model', 'from:', 'to:', 'class', 'id']);
@endphp
<tk:fieldset
    :attributes="$attributes->only(['class', 'id'])->withDataKey('range')"
    :x-data="'range('.Js::from(['message' => __('The minimum is greater than the maximum.')]).')'"
    :$label
    :$description
    :$size
>
    <div class="flex items-start gap-2 *:min-w-0 *:flex-1">
        @foreach (['from' => $fromLabel ?? 'From', 'to' => $toLabel ?? 'To'] as $end => $endLabel)
            @php
                $endAttributes = $inputAttributes
                    ->merge(array_filter([
                        $wireModelKey => $wireModelKey ? $model.'.'.$end : null,
                        $xModelKey => $xModelKey ? $model.'.'.$end : null,
                        'name' => $name ? $name.'['.$end.']' : null,
                        'value' => $model === null ? ($value[$end] ?? null) : null,
                    ], fn ($item) => $item !== null), escape: false)
                    ->merge($attributes->prefixed($end.':')->getAttributes(), escape: false);
            @endphp
            @if ($type === 'money')
                <tk:money
                    :attributes="$endAttributes"
                    :label="$endLabel"
                    :$size
                />
            @else
                <tk:input
                    :attributes="$endAttributes"
                    :type="$type ?: 'number'"
                    :label="$endLabel"
                    :$size
                />
            @endif
        @endforeach
    </div>

    <tk:error :name="$name ?? $model" />

    <p
        x-show="invalid"
        x-text="message"
        x-cloak
        class="text-sm text-red-600 dark:text-red-400"
        role="alert"
    ></p>
</tk:fieldset>
