@props([
    'label' => null,
    'icon' => null,
    'hideFrom' => null,
    'spacer' => null,
    'variant' => null,
    'size' => null,
    'tooltip' => null,
])
@php
    $label = TALLKit::hasContent($label) ? $label : 'Add';

    $hidden = match ($hideFrom) {
        null, false, '' => null,
        'sm' => 'sm:hidden',
        'md' => 'md:hidden',
        'lg' => 'lg:hidden',
        'xl' => 'xl:hidden',
        '2xl' => '2xl:hidden',
        default => throw new InvalidArgumentException('tk:fab hide-from takes sm, md, lg, xl or 2xl.'),
    };
@endphp
@if ($spacer !== false)
    <div
        aria-hidden="true"
        {{
            $attributes->prefixed('spacer:')
                ->withDataKey('fab-spacer')
                ->classes('h-[calc(5.5rem+env(safe-area-inset-bottom))] shrink-0 print:hidden', $hidden)
        }}
    ></div>
@endif
<tk:button
    circle
    :variant="$variant ?? 'primary'"
    :size="$size ?? 'lg'"
    :icon="TALLKit::hasContent($icon) ? $icon : 'mdi:plus'"
    :aria-label="$label"
    :tooltip="$tooltip === false ? null : ($tooltip ?? $label)"
    :attributes="$attributes->whereDoesntStartWith('spacer:')
        ->withDataKey('fab')
        ->classes(
            '
                fixed end-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-40
                size-14 shadow-lg print:hidden
            ',
            $hidden,
        )"
/>
