@aware(['size', 'inline', 'divided', 'placeholder' => '—'])
@props([
    'label' => null,
    'value' => null,
    'icon' => null,
    'size' => null,
    'inline' => null,
    'divided' => null,
    'placeholder' => '—',
])
@php
    $value = TALLKit::hasContent($slot) ? $slot : $value;
    $hasValue = TALLKit::hasContent($value);
    [$slotOpen, $slotClose] = TALLKit::fragmentMarkers($slot);
@endphp
@if ($hasValue || $placeholder !== false || $slotOpen->isNotEmpty())
    <div {{
        $attributes
            ->withDataKey('data-list-item')
            ->whereDoesntStartWith(['label:', 'value:'])
            ->classes(
                $inline ? 'flex items-baseline justify-between' : 'flex flex-col items-start',
                $inline ? TALLKit::gap(size: $size, mode: 'large') : TALLKit::gap(size: $size, mode: 'smallest'),
                $divided ? TALLKit::paddingBlock(size: $size) : null,
            )
    }}>
        <tk:text
            :attributes="$attributes->prefixed('label:')"
            as="dt"
            variant="subtle"
            :$label
            :$icon
            :$size
        />

        <tk:text
            :attributes="$attributes->prefixed('value:')->classes($inline ? 'text-end' : null)"
            as="dd"
            variant="strong"
            :$size
        >
            @if ($hasValue)
                {{ $value }}
            @else
                {{ $slotOpen }}
                @if ($placeholder !== false)
                    <span aria-hidden="true">{{ $placeholder }}</span>
                    <span class="sr-only">{{ __('Not provided') }}</span>
                @endif
                {{ $slotClose }}
            @endif
        </tk:text>
    </div>
@endif
