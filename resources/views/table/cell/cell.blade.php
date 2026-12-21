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
            ->merge($stack ? ['role' => 'cell'] : [])
    }}
>
    {{-- The column heading, shown only while the table is stacked as cards; screen readers already have the header. --}}
    @if ($stack && TALLKit::hasContent($heading))
        <span
            {{ TALLKit::dataKey('cell-heading') }}
            aria-hidden="true"
            class="hidden"
        >{{ is_string($heading) ? TALLKit::translate($heading) : $heading }}</span>
    @endif
    <div {{
        $attributes->prefixed('container:')->classes(
            'flex items-center gap-2',
            match ($align) {
                'center' => 'text-center justify-center',
                'right' => 'text-end justify-end',
                default => 'text-start justify-start',
            })
    }}>
        {{ $slot->hasActualContent() ? $slot : TALLKit::translate($label) }}
    </div>
</td>
