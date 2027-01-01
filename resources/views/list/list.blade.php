@props([
    'marker' => null,
    'items' => null,
    'size' => null,
])
@php
    $tag = $marker === 'decimal' ? 'ol' : 'ul';
@endphp
@if (collect($items)->isNotEmpty() || TALLKit::rendersSlot($slot))
    <{{ $tag }}
        {{
            $attributes
                ->withDataKey('list')
                ->whereDoesntStartWith(['li:', 'item:'])
            // Safari does not announce a list whose markers CSS removes: the role brings it back.
                ->when($marker === 'none', fn ($attrs) => $attrs->merge(['role' => 'list']))
                ->classes(
                    'list-inside',
                    match ($marker) {
                        'none' => 'list-none',
                        default => 'list-disc',
                        'decimal' => 'list-decimal',
                    },
                )
        }}
    >
        {{ $slot }}

        @foreach (collect($items) as $index => $item)
            <li {{
                $attributes->prefixed('li:')
                    ->wireKey(TALLKit::elementId(prefix: 'list-item', name: (string) $index))
            }}>
                <tk:text
                    :attributes="$attributes->prefixed('item:')->classes($attributes->has('item:icon') ? null : '[:where(&)]:inline')"
                    :label="$item"
                    :$size
                    as="span"
                />
            </li>
        @endforeach
    </{{ $tag }}>
@endif
