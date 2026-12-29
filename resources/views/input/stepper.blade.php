@props([
    'size' => null,
])
<span {{
    $attributes->whereDoesntStartWith(['decrease:', 'increase:'])
        ->withDataKey('input-stepper')
        ->merge([
            'wire:ignore.self' => true,
            'x-data' => 'inputStepper()',
        ])
        ->classes('flex items-center')
}}>
    @foreach (['decrease' => ['Decrease', 'mdi:minus'], 'increase' => ['Increase', 'mdi:plus']] as $part => [$label, $icon])
        {{-- Out of the tab order: the arrow keys step the focused input, as on a native spinbutton. --}}
        <tk:button
            :attributes="$attributes->prefixed($part.':')
                ->withDataKey('input-'.$part)
                ->classes(
                    '
                        min-w-6 min-h-6 touch-manipulation select-none
                        disabled:opacity-40
                        [[data-tallkit-field-control]:has([data-tallkit-input]:is(:disabled,[readonly]))_&]:pointer-events-none
                        [[data-tallkit-field-control]:has([data-tallkit-input]:is(:disabled,[readonly]))_&]:opacity-40
                    '
                )"
            :aria-label="$label"
            :$icon
            :$size
            variant="none"
            tabindex="-1"
        />
    @endforeach
</span>
