@props([
    ...TALLKit::fieldProps(),
    'items' => null,
    'selectable' => null,
    'checkable' => null,
    'expanded' => null,
    'persist' => null,
])
@php
    [$name, $fieldName, $label, , $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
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
    $named = $attributes->has('aria-label') || $attributes->has('aria-labelledby');
@endphp
@if (collect($items)->isNotEmpty() || TALLKit::hasContent($slot))
    {{-- field: stays on the hidden input; the tree isn't a labelable element, so its label is a span. --}}
    <tk:field.wrapper
        :$name
        :attributes="$attributes->withFieldProps(get_defined_vars())->whereDoesntStartWith('field:')->merge(['label:as' => 'span'])"
    >
        <div {{
            $attributes->withoutFieldPrefixes(['wire:model', 'x-model', 'tree:', 'item:'])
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

            {{-- Livewire's morph keys an element by its id when it has no wire:key: a generated id that moved would swap the list under the script. --}}
            <ul {{
                $attributes->prefixed('tree:', with: $labelling)
                    ->except('aria-describedby')
                    ->wireKey(TALLKit::elementId(prefix: 'tree', name: 'list'))
                    ->ariaLabel($named || TALLKit::hasContent($label) ? null : TALLKit::labelFromName($fieldName))
                    ->merge([
                        'id' => $id,
                        'role' => 'tree',
                        'aria-labelledby' => $named ? null : TALLKit::fieldLabelId($id, $label),
                        'aria-describedby' => TALLKit::describedBy($attributes->get('aria-describedby'), $attributes->get('tree:aria-describedby'), TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError)),
                        ...TALLKit::fieldInvalidAttributes($invalid),
                    ])
                    ->classes('flex flex-col')
            }}>
                {{ $slot }}

                {{-- Keyed by value path: Livewire only needs keys unique among siblings, and a generated tree id moves with the fields rendered before it. --}}
                @foreach (collect($items) as $item)
                    <tk:tree.item
                        :attributes="$attributes->prefixed('item:')->wireKey(TALLKit::elementId(prefix: 'tree', name: 'item').'-'.($item['id'] ?? $item['value'] ?? $loop->index))"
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
    </tk:field.wrapper>
@endif
