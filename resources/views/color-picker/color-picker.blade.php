@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'trigger' => null,
    'format' => null,
    'preview' => null,
    'swatches' => null,
    'clearable' => null,
    'copyable' => null,
    'dropper' => null,
    'live' => null,
    'keepOpen' => null,
])
@php
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $value = TALLKit::fieldOldValue($fieldName, $value);
    $locked = $attributes->isEnabled('disabled') || $attributes->isEnabled('readonly');
    $placeholderText = TALLKit::plainText($placeholder);
    $placeholderText = $placeholderText !== '' ? $placeholderText : match ($format) {
        'hexa' => '#00000000',
        'rgba' => 'rgba(0, 0, 0, 0)',
        'hsla' => 'hsla(0, 0%, 0%, 0)',
        default => __('Transparent'),
    };
@endphp
<tk:field.wrapper
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())"
>
    <div
        wire:ignore.self
        x-data="colorPicker({{
            Js::from([
                'value' => $value,
                'format' => $format,
            ])
        }})"
        {{
            $attributes->prefixed('picker:')
                ->merge(['wire:key' => $attributes->get('wire:key')])
                ->classes(['flex-1' => $trigger !== 'button'])
                ->merge(['x-effect' => $live ? "setLive(($live) ?? null)" : false])
        }}
    >
        @if ($trigger === 'button')
            <input
                type="hidden"
                {{
                    $attributes
                        ->withDataKey('color-picker')
                        ->merge([
                            'name' => $name,
                            'value' => TALLKit::unlessWireModel($value, $attributes, $wireModel),
                            'wire:model' => $wireModel,
                            'data-invalid' => $invalid ? true : null,
                        ])
                        ->withoutFieldPrefixes([
                            'picker:', 'trigger:',
                            'dropdown:', 'popover:', 'swatch:', 'option:', 'footer:', 'custom:', 'dropper:', 'clearable:',
                        ])
                        ->except(['wire:key', 'aria-label', 'aria-labelledby'])
                }}
            />

            <tk:color-picker.button
                :attributes="$attributes->prefixed('trigger:',
                        with: ['dropdown:', 'popover:', 'swatch:', 'option:', 'footer:', 'custom:', 'dropper:', 'clearable:', 'aria-label']
                    )
                    ->withDataKey('control')
                    ->merge([
                        ...TALLKit::fieldInvalidAttributes($invalid),
                        TALLKit::dataKey('group-target') => true,
                        ...(TALLKit::hasContent($label) || TALLKit::hasAriaName($attributes) || $attributes->has('trigger:tooltip') ? [] : ['aria-label' => 'Pick color']),
                    ])
                    ->classes(
                        TALLKit::roundedSize(size: $size, mode: 'large'),
                        TALLKit::widthHeight(size: $size, mode: 'large'),
                        TALLKit::controlFocusRing(color: $color, expanded: true),
                        match ($preview) {
                            'underline' => 'p-1.5! w-auto h-auto tallkit-control-focus-ring-expanded',
                            default => '
                                tallkit-control-standalone-expanded
                                tallkit-control-invalid-border
                            ',
                        },
                    )
                "
                variant="subtle"
                :$id
                :aria-describedby="TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError)"
                :$preview
                :$icon
                :$swatches
                :$clearable
                :$dropper
                :$size
                :$keepOpen
                :disabled="$locked"
                :standalone="false"
            />
        @else
            <tk:field.control
                :$size
                :attributes="$attributes->withFieldControlProps(get_defined_vars())
                    ->classes(
                        'tallkit-control-wrapper-expanded',
                        TALLKit::roundedSize(size: $size, mode: 'large'),
                        TALLKit::controlFocusRingNested(color: $color, expanded: true),
                    )
                "
            >
                <x-slot:prepend>
                    {{ $prepend ?? '' }}

                    <tk:color-picker.button
                        :attributes="$attributes->prefixed('trigger:',
                                with: ['dropdown:', 'popover:', 'swatch:', 'option:', 'footer:', 'custom:', 'dropper:', 'clearable:']
                            )
                            ->classes(
                                'shrink-0',
                                TALLKit::roundedSize(size: $size),
                                TALLKit::widthHeight(size: $size),
                            )
                            ->merge([
                                TALLKit::dataKey('group-target') => false,
                            ])
                        "
                        :aria-label="! $attributes->has('trigger:tooltip') ? 'Pick color' : null"
                        :disabled="$locked"
                        :icon="false"
                        :$swatches
                        :$clearable
                        :$dropper
                        :$size
                        :$keepOpen
                        :standalone="false"
                    />
                </x-slot:prepend>

                <input
                    type="text"
                    dir="ltr"
                    autocomplete="off"
                    placeholder="{{ $placeholderText }}"
                    @focus="$el.select()"
                    @blur="commitTyped($el.value)"
                    @keydown.enter.prevent="
                        commitTyped($el.value);
                        $el.blur();
                    "
                    {{
                        $attributes
                            ->withDataKey('color-picker')
                            ->withDataKey('input')
                            ->withDataKey('control')
                            ->withDataKey('group-target')
                            ->merge([
                                'name' => $name,
                                'id' => $id,
                                'value' => TALLKit::unlessWireModel($value, $attributes, $wireModel),
                                'wire:model' => $wireModel,
                                'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                                ...TALLKit::fieldInvalidAttributes($invalid),
                            ])
                            ->withoutFieldPrefixes([
                                'picker:', 'trigger:', 'copyable:', 'input:',
                                'dropdown:', 'popover:', 'swatch:', 'option:', 'footer:', 'custom:', 'dropper:', 'clearable:',
                            ])
                            ->except(['class', 'wire:key'])
                            ->classes(
                                '
                                    tallkit-field-control-base
                                    peer
                                ',
                                TALLKit::fontSize(size: $size, mode: 'large'),
                                TALLKit::height(size: $size),
                                TALLKit::paddingStart(size: $size, mode: 'large'),
                                TALLKit::paddingEnd(size: $size, mode: 'large'),
                                $attributes->pull('input:class'),
                            )
                    }}
                />

                @if (TALLKit::clearableEnabled($clearable) || $copyable)
                    <x-slot:append>
                        {{ $append ?? '' }}

                        @if (TALLKit::clearableEnabled($clearable))
                            <tk:clearable
                                :attributes="$attributes->prefixed('clearable:')"
                                :$size
                                :label="TALLKit::clearableLabel($clearable, $attributes->get('clearable:label'))"
                                action="clear()"
                            />
                        @endif

                        @if ($copyable)
                            <tk:copyable
                                :attributes="$attributes->prefixed('copyable:')"
                                :$size
                                :label="TALLKit::stringOr($copyable)"
                            />
                        @endif
                    </x-slot:append>
                @endif
            </tk:field.control>
        @endif
    </div>
</tk:field.wrapper>
