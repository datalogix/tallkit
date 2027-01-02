@aware(['size', 'checkable'])
@props([
    'size' => null,
    'checkable' => null,
    'value' => null,
    'label' => null,
    'icon' => null,
    'disabled' => null,
    'expanded' => null,
    'items' => null,
])
@php
    $children = collect($items);
    $parent = $children->isNotEmpty() || TALLKit::rendersSlot($slot);
    $value = TALLKit::optionValue($value);
    $value = is_scalar($value) && $value !== '' ? (string) $value : TALLKit::plainText($label);
    $disabled = filter_var($disabled, FILTER_VALIDATE_BOOLEAN);
    $expanded = filter_var($expanded, FILTER_VALIDATE_BOOLEAN);
@endphp
<li {{
    $attributes->whereDoesntStartWith(['row:', 'label:', 'group:'])
        ->withDataKey('tree-item', $value)
        ->merge([
            'role' => 'treeitem',
            'tabindex' => '-1',
            'aria-expanded' => $parent ? ($expanded ? 'true' : 'false') : null,
            'aria-disabled' => $disabled ? 'true' : null,
        ])
}}>
    {{-- The states are styled in resources/css/tree.css, not on each row. --}}
    <div {{
        $attributes->prefixed('row:')
            ->withDataKey('tree-row')
            ->classes(
                TALLKit::gap(size: $size, mode: 'small'),
                TALLKit::paddingInline(size: $size, mode: 'smallest'),
                TALLKit::paddingBlock(size: $size, mode: 'smallest'),
            )
    }}>
        <span
            {{ TALLKit::dataKey('tree-toggle') }}
            aria-hidden="true"
            class="{{ TALLKit::widthHeight(size: $size, mode: 'small') }}"
        >
            @if ($parent)
                <tk:icon
                    icon="mdi:chevron-right"
                    class="size-full"
                />
            @endif
        </span>

        {{-- The item carries aria-checked: the box only draws it, the check or the dash of one svg. --}}
        @if ($checkable)
            <span
                {{ TALLKit::dataKey('tree-check') }}
                aria-hidden="true"
                class="{{ TALLKit::widthHeight(size: $size, mode: 'small') }}"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="currentColor"
                >
                    <path d="M21 7L9 19l-5.5-5.5l1.41-1.41L9 16.17L19.59 5.59z" />
                    <path d="M19 13H5v-2h14z" />
                </svg>
            </span>
        @endif

        <tk:text
            :attributes="$attributes->prefixed('label:')
                    ->withDataKey('tree-label')
                    ->classes('min-w-0 flex-1 justify-start text-start')"
            :$label
            :$icon
            :$size
            as="span"
        />
    </div>

    @if ($parent)
        <ul {{
            $attributes->prefixed('group:')
                ->merge(['role' => 'group', 'hidden' => ! $expanded])
                ->classes(TALLKit::sizeScaleClass(size: $size, name: 'ps', values: ['3', '3.5', '4', '4.5', '5', '5', '5']))
        }}>
            {{ $slot }}

            @foreach ($children as $child)
                <tk:tree.item
                    :attributes="$attributes->only([])->wireKey(($attributes->get('wire:key') ?? TALLKit::elementId(prefix: 'tree', name: 'item').'-'.$value).'-'.($child['id'] ?? $child['value'] ?? $loop->index))"
                    :value="$child['id'] ?? $child['value'] ?? null"
                    :label="$child['label'] ?? null"
                    :icon="$child['icon'] ?? null"
                    :disabled="$child['disabled'] ?? null"
                    :expanded="$child['expanded'] ?? null"
                    :items="$child['children'] ?? null"
                />
            @endforeach
        </ul>
    @endif
</li>
