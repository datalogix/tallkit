@props([
    'id' => null,
    'items' => null,
    'size' => null,
    'label' => null,
    'value' => null,
    'selectable' => null,
    'checkable' => null,
    'expanded' => null,
    'persist' => null,
])
@php
    [$name, $fieldName, $label, , , $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id);
    $checkable = (bool) $checkable;
    $selectable = ! $checkable && (bool) $selectable;
    $value = TALLKit::optionValue(TALLKit::fieldOldValue($fieldName, $value));

    if ($checkable) {
        $value = is_string($value) ? explode(',', $value) : Arr::wrap($value);
        $value = array_values(array_filter(array_map('strval', $value), 'strlen'));
    } else {
        $value = is_scalar($value) && $value !== '' ? (string) $value : null;
    }

    $labelling = ['aria-label', 'aria-labelledby', 'aria-describedby'];
    $models = $attributes->whereStartsWith(['wire:model', 'x-model']);
    $bound = ($checkable || $selectable) && ($name || $wireModel || $models->isNotEmpty());
    $listName = $checkable && $name ? Str::finish(Str::before($name, '[]'), '[]') : null;
@endphp
@if (collect($items)->isNotEmpty() || $slot->hasActualContent())
    <div {{
        $attributes->whereDoesntStartWith(['wire:model', 'x-model', 'tree:', 'field:', 'item:'])
            ->except($labelling)
            ->withDataKey('tree')
            ->withDataKey('tree-checkable', $checkable)
            ->withDataKey('tree-selectable', $selectable)
            ->merge([
                'x-data' => 'tree('.Js::from([
                    'value' => $value,
                    'checkable' => $checkable,
                    'selectable' => $selectable,
                    'expanded' => (bool) $expanded,
                    'persist' => TALLKit::hasContent($persist) ? (string) $persist : null,
                ]).')',
            ])
            ->classes(TALLKit::fontSize(size: $size))
    }}>
        @if ($bound)
            <input
                type="hidden"
                {{
                    $attributes->prefixed('field:')
                        ->merge($models->getAttributes())
                        ->withDataKey('tree-field')
                        ->merge([
                            'name' => $checkable ? null : $name,
                            'value' => TALLKit::unlessWireModel($checkable ? implode(',', $value) : $value, $attributes, $wireModel),
                            'wire:model' => $wireModel ?: null,
                        ])
                }}
            />

            @if ($listName && ! TALLKit::isRenderingLivewire())
                <template x-for="item in value">
                    <input
                        type="hidden"
                        name="{{ $listName }}"
                        :value="item"
                    />
                </template>
            @endif
        @endif

        <ul {{
            $attributes->prefixed('tree:', with: $labelling)
                ->ariaLabel($label)
                ->merge(['id' => $id, 'role' => 'tree'])
                ->classes('flex flex-col')
        }}>
            {{ $slot }}

            @foreach (collect($items) as $item)
                <tk:tree.item
                    :attributes="$attributes->prefixed('item:')->wireKey($id.'-'.($item['id'] ?? $item['value'] ?? $loop->index))"
                    :value="$item['id'] ?? $item['value'] ?? null"
                    :label="$item['label'] ?? null"
                    :icon="$item['icon'] ?? null"
                    :disabled="$item['disabled'] ?? null"
                    :expanded="$item['expanded'] ?? null"
                    :items="$item['children'] ?? null"
                />
            @endforeach
        </ul>
    </div>
@endif
