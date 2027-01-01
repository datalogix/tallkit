@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'multiple' => null,
    'rows' => null,
])
@php
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $value = TALLKit::optionValue(TALLKit::fieldOldValue($fieldName, $value));
    $hasControl = TALLKit::hasContent($prepend, $icon, $append, $loading, $iconTrailing, $kbd) || $attributes->has('class');
    $options = TALLKit::parseOptions(attributes: $attributes);

    $valueStrings = array_map('strval', Arr::wrap($value));
    $optionValues = collect($options)->flatMap(fn ($item, $key) => is_array($item) ? array_keys($item) : [$key])->all();
    $hasMatchingOption = (bool) array_intersect($valueStrings, array_map('strval', $optionValues));
@endphp
<tk:field.wrapper
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())"
>
    <tk:field.control
        :$size
        :attributes="$attributes->withFieldControlProps(get_defined_vars())
            ->when(
                $hasControl,
                fn ($attrs) => $attrs->classes(
                    'tallkit-control-wrapper',
                    TALLKit::roundedSize(size: $size, mode: 'large'),
                    TALLKit::controlFocusRingNested(color: $color),
                ),
            )
        "
    >
        <select
            {{
                $attributes
                    ->withDataKey('select')
                    ->translateAriaLabel()
                    ->withDataKey('control')
                    ->withDataKey('group-target')
                    ->merge([
                        'name' => $multiple && $name && ! str_ends_with($name, '[]') ? $name.'[]' : $name,
                        'id' => $id,
                        'multiple' => $multiple ? true : null,
                        'size' => $multiple ? ($rows ?? 5) : null,
                        'wire:model' => $wireModel,
                        'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                        ...TALLKit::fieldInvalidAttributes($invalid),
                    ])
                    ->withoutFieldPrefixes(['select:', 'placeholder:', 'optgroup:', 'option:'])
                    ->except('class')
                    ->classes(
                        '
                            tallkit-field-control-base
                            peer

                            truncate

                            has-[option.placeholder:checked]:tallkit-placeholder-text

                            dark:[&_*]:text-white

                            bg-size-[1.5em_1.5em]
                            bg-no-repeat

                            bg-position-[right_.5rem_center]
                            rtl:bg-position-[left_.5rem_center]
                        ',
                        TALLKit::fontSize(size: $size, mode: 'large'),
                        TALLKit::paddingStart(size: $size, mode: 'large'),
                        $multiple ? TALLKit::paddingEnd(size: $size, mode: 'large') : '[:where(&)]:pe-9',
                        $multiple ? 'dark:[&_option:checked]:bg-zinc-500' : 'dark:[&_option]:bg-zinc-700',
                        TALLKit::sizeScaleClass(size: $size, name: 'min-h', values: ['8', '9', '10', '12', '14', '16', '18']),
                        $attributes->pull('select:class'),
                    )
                    ->when(
                        $multiple,
                        fn ($attrs) => $attrs->classes(
                            TALLKit::paddingEnd(size: $size, mode: 'large'),
                            'overflow-auto bg-none',
                            match ($size) {
                                'xs' => 'py-2 [&_*]:py-1 space-y-1 [&_option]:px-2 [&_option]:rounded-md [&>optgroup>option]:ms-2 [&>optgroup]:space-y-1 [&>optgroup>option:first-child]:mt-1 [&>optgroup>option:last-child]:mb-1',
                                'sm' => 'py-2.5 [&_*]:py-1 space-y-1 [&_option]:px-2.5 [&_option]:rounded-md [&>optgroup>option]:ms-2.5 [&>optgroup]:space-y-1 [&>optgroup>option:first-child]:mt-1 [&>optgroup>option:last-child]:mb-1',
                                default => 'py-3 [&_*]:py-1.5 space-y-1.5 [&_option]:px-3 [&_option]:rounded-lg [&>optgroup>option]:ms-3 [&>optgroup]:space-y-1.5 [&>optgroup>option:first-child]:mt-1.5 [&>optgroup>option:last-child]:mb-1.5',
                                'lg' => 'py-3.5 [&_*]:py-1.5 space-y-1.5 [&_option]:px-3.5 [&_option]:rounded-lg [&>optgroup>option]:ms-3.5 [&>optgroup]:space-y-1.5 [&>optgroup>option:first-child]:mt-1.5 [&>optgroup>option:last-child]:mb-1.5',
                                'xl' => 'py-4 [&_*]:py-2 space-y-2 [&_option]:px-4 [&_option]:rounded-lg [&>optgroup>option]:ms-4 [&>optgroup]:space-y-2 [&>optgroup>option:first-child]:mt-2 [&>optgroup>option:last-child]:mb-2',
                                '2xl' => 'py-4.5 [&_*]:py-2 space-y-2 [&_option]:px-4.5 [&_option]:rounded-xl [&>optgroup>option]:ms-4.5 [&>optgroup]:space-y-2 [&>optgroup>option:first-child]:mt-2 [&>optgroup>option:last-child]:mb-2',
                                '3xl' => 'py-5 [&_*]:py-2.5 space-y-2.5 [&_option]:px-4 [&_option]:rounded-xl [&>optgroup>option]:ms-5 [&>optgroup]:space-y-2.5 [&>optgroup>option:first-child]:mt-2.5 [&>optgroup>option:last-child]:mb-2.5',
                            },
                        ),
                    )
                    ->when(
                        ! $hasControl,
                        fn ($attrs) => $attrs->classes(
                            'tallkit-control-standalone',
                            TALLKit::roundedSize(size: $size, mode: 'large'),
                            TALLKit::controlFocusRing(color: $color),
                        ),
                    )
            }}
        >
            @if (($placeholder ?? true) && ! $multiple)
                <tk:select.option
                    :attributes="$attributes->prefixed('placeholder:')->classes('placeholder')"
                    :label="TALLKit::hasContent($placeholder) && $placeholder !== true ? $placeholder : '---'"
                    :selected="! $hasMatchingOption"
                    :value="''"
                />
            @endif

            @if (TALLKit::hasContent($slot))
                {{ $slot }}
            @else
                {{ ($slotMarkers = TALLKit::fragmentMarkers($slot))[0] }}
                @foreach ($options as $optionItemValue => $optionItemLabel)
                    @if (is_array($optionItemLabel))
                        <optgroup
                            {{ $attributes->prefixed('optgroup:') }}
                            label="{{ TALLKit::translate($optionItemValue ?: '---') }}"
                        >
                            @foreach ($optionItemLabel as $optionItemGroupValue => $optionItemGroupLabel)
                                <tk:select.option
                                    :attributes="$attributes->prefixed('option:')
                                        ->wireKey(TALLKit::elementId(prefix: 'select-option', name: (string) $optionItemGroupValue))
                                    "
                                    :label="$optionItemGroupLabel"
                                    :selected="in_array((string) $optionItemGroupValue, $valueStrings, true)"
                                    :value="$optionItemGroupValue"
                                />
                            @endforeach
                        </optgroup>
                    @else
                        <tk:select.option
                            :attributes="$attributes->prefixed('option:')
                                ->wireKey(TALLKit::elementId(prefix: 'select-option', name: (string) $optionItemValue))
                            "
                            :label="$optionItemLabel"
                            :selected="in_array((string) $optionItemValue, $valueStrings, true)"
                            :value="$optionItemValue"
                        />
                    @endif
                @endforeach
                {{ $slotMarkers[1] }}
            @endif
        </select>
    </tk:field.control>
</tk:field.wrapper>
