@aware(['dense', 'toggleable' => null, 'pinnable' => null, 'stack' => null])
@props([
    'align' => null,
    'label' => null,
    'sticky' => null,
    'column' => null,
    'toggleable' => null,
    'pinnable' => null,
    'hidden' => null,
    'heading' => null,
])
@php
    $columnAttributes = TALLKit::tableColumnAttributes(
        name: $column !== null && $column !== '' ? (string) $column : null,
        toggleable: (bool) $toggleable,
        hidden: (bool) $hidden,
        sticky: $sticky,
        pinnable: (bool) $pinnable && $column !== null && $column !== '',
    );
    // Stacked, the column heading goes in an attribute the CSS shows beside the value, silent for screen readers.
    $stacked = TALLKit::tableStacked($stack);
@endphp
<td
    {{
        $attributes
            ->whereDoesntStartWith(['container:'])
            ->classes([
                'py-4 px-6' => ! $dense,
                'p-2.5' => $dense,
                'tallkit-table-sticky-column' => $sticky && $sticky !== 'left',
                '
                    [:where(&)]:font-normal [:where(&)]:text-sm
                ',
                TALLKit::neutralText(prefix: '[:where(&)]:'),
            ])
            ->merge($columnAttributes->getAttributes(), escape: false)
            ->merge($stacked ? ['role' => 'cell'] : [])
            ->merge($stacked && TALLKit::hasContent($heading) ? [TALLKit::dataKey('cell-heading') => (string) TALLKit::translate($heading)] : [])
    }}
>
    <div {{
        $attributes->prefixed('container:')->classes(
            'flex items-center gap-2',
            match ($align) {
                'center' => 'text-center justify-center',
                'right' => 'text-end justify-end',
                default => 'text-start justify-start',
            })
    }}>
        {{ ($slotMarkers = TALLKit::fragmentMarkers($slot))[0] }}{{ TALLKit::hasContent($slot) ? $slot : TALLKit::translate($label) }}{{ $slotMarkers[1] }}
    </div>
</td>
