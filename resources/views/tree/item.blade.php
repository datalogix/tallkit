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
    $parent = $children->isNotEmpty() || $slot->hasActualContent();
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
        ->classes('outline-none')
}}>
    <div
        {{
            $attributes->prefixed('row:')
                ->withDataKey('tree-row')
                ->classes(
                    '
                        flex items-center rounded-md select-none cursor-default
                        hover:bg-zinc-100 dark:hover:bg-white/5
                        [[role=treeitem]:focus-visible>&]:tallkit-focus-outline [[role=treeitem]:focus-visible>&]:-outline-offset-2
                        [[aria-selected=true]>&]:bg-zinc-100 [[aria-selected=true]>&]:font-medium dark:[[aria-selected=true]>&]:bg-white/10
                        [[aria-disabled=true]_&]:opacity-50 [[aria-disabled=true]_&]:hover:bg-transparent
                    ',
                    TALLKit::gap(size: $size, mode: 'small'),
                    TALLKit::paddingInline(size: $size, mode: 'smallest'),
                    TALLKit::paddingBlock(size: $size, mode: 'smallest'),
                )
        }}
    >
        <span
            {{ TALLKit::dataKey('tree-toggle') }}
            aria-hidden="true"
            class="{{ TALLKit::widthHeight(size: $size, mode: 'small') }} flex shrink-0 items-center justify-center"
        >
            @if ($parent)
                <tk:icon
                    icon="mdi:chevron-right"
                    class="[[aria-expanded=true]>[data-tallkit-tree-row]_&]:rotate-90 size-full transition-transform motion-reduce:transition-none rtl:rotate-180"
                />
            @endif
        </span>

        {{-- The item carries aria-checked: the box only draws it. --}}
        @if ($checkable)
            <span
                {{ TALLKit::dataKey('tree-check') }}
                aria-hidden="true"
                class="
                {{ TALLKit::widthHeight(size: $size, mode: 'small') }}
                flex shrink-0 items-center justify-center rounded border border-zinc-300 bg-white dark:border-white/20 dark:bg-white/5
                [[aria-checked=true]>[data-tallkit-tree-row]_&]:border-transparent [[aria-checked=true]>[data-tallkit-tree-row]_&]:bg-zinc-800 dark:[[aria-checked=true]>[data-tallkit-tree-row]_&]:bg-white
                [[aria-checked=mixed]>[data-tallkit-tree-row]_&]:border-transparent [[aria-checked=mixed]>[data-tallkit-tree-row]_&]:bg-zinc-800 dark:[[aria-checked=mixed]>[data-tallkit-tree-row]_&]:bg-white
            "
            >
                <tk:icon
                    icon="mdi:check"
                    class="[[aria-checked=true]>[data-tallkit-tree-row]_&]:block hidden size-full text-white dark:text-zinc-700"
                />
                <tk:icon
                    icon="mdi:minus"
                    class="[[aria-checked=mixed]>[data-tallkit-tree-row]_&]:block hidden size-full text-white dark:text-zinc-700"
                />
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
                    :attributes="$attributes->only([])->wireKey(($attributes->get('wire:key') ?? $value).'-'.($child['id'] ?? $child['value'] ?? $loop->index))"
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
