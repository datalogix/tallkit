@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'type' => null,
    'mask' => null,
    'clearable' => null,
    'copyable' => null,
    'viewable' => null,
    'stepper' => null,
    'old' => null,
])
@php
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $placeholderText = TALLKit::plainText($placeholder);
    $type ??= $stepper ? 'number' : TALLKit::fieldType(name: $name);
    $mask = TALLKit::fieldMask(name: $name, mask: $mask, type: $type, autocomplete: $attributes->get('autocomplete'));
    $viewable ??= $type === 'password';
    $value = $old === false || in_array($type, ['checkbox', 'radio', 'range', 'submit', 'reset', 'button'], true) ? $value : TALLKit::fieldOldValue($fieldName, $value, $type);
    $value = match ($type) {
        'date' => TALLKit::fieldDateValue($value),
        'datetime-local' => TALLKit::fieldDateValue($value, 'Y-m-d\TH:i'),
        'time' => TALLKit::fieldDateValue($value, 'H:i'),
        'month' => TALLKit::fieldDateValue($value, 'Y-m'),
        default => $value,
    };
    $clearable = TALLKit::clearableEnabled($clearable) ? TALLKit::clearableLabel($clearable, $attributes->get('clearable:label'), true) : false;
    $hasControl = $clearable || $copyable || $viewable || $stepper || TALLKit::hasContent($prepend, $icon, $append) || $loading || $iconTrailing || $kbd || $attributes->has('class');
@endphp
@if ($type === 'file')
    <tk:upload
        :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())"
        :$name
    >
        {{ $slot }}
    </tk:upload>
@elseif ($type === 'checkbox')
    <tk:checkbox
        :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())"
        :$name
    >
        {{ $slot }}
    </tk:checkbox>
@elseif ($type === 'radio')
    <tk:radio
        :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())"
        :$name
    >
        {{ $slot }}
    </tk:radio>
@elseif ($type === 'reset' || $type === 'button')
    <tk:button
        :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())"
        :$type
        :$name
    >
        {{ $slot }}
    </tk:button>
@elseif ($type === 'submit')
    <tk:submit
        :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())"
        :$name
    >
        {{ $slot }}
    </tk:submit>
@elseif ($type === 'range')
    <tk:slider
        :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())"
        :$name
    >
        {{ $slot }}
    </tk:slider>
@else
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
            <input
                {{
                    $attributes
                        ->withDataKey('input')
                        ->translateAriaLabel()
                        ->withDataKey('control')
                        ->withDataKey('group-target')
                        ->merge([
                            'type' => $type,
                            'name' => $name,
                            'id' => $id,
                            'value' => TALLKit::unlessWireModel($value ?? $slot, $attributes, $wireModel),
                            'placeholder' => $placeholderText !== '' ? $placeholderText : null,
                            'wire:model' => $wireModel,
                            'x-data' => $mask ? true : null,
                            'x-mask' => $mask,
                            'maxlength' => in_array('cc-name', preg_split('/\s+/', (string) $attributes->get('autocomplete')), true) ? 26 : null,
                            'inputmode' => $mask && $type === 'text' && preg_match('/^[^a-zA-Z*]*$/', $mask) ? 'numeric' : null,
                            'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                            ...TALLKit::fieldInvalidAttributes($invalid),
                        ])
                        ->withoutFieldPrefixes(['input:', 'clearable:', 'copyable:', 'viewable:', 'stepper:'])
                        ->except('class')
                        ->classes(
                            '
                                tallkit-field-control-base
                                peer
                            ',
                            TALLKit::fontSize(size: $size, mode: 'large'),
                            TALLKit::height(size: $size),
                            TALLKit::paddingStart(size: $size, mode: 'large'),
                            TALLKit::paddingEnd(size: $size, mode: 'large'),
                            match ($type) {
                                'color' => TALLKit::hasContent($prepend, $icon) ? '' : 'ps-1 pe-1',
                                default => '',
                            },
                            // The buttons replace the native spinner.
                            $stepper ? '[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none' : '',
                            $attributes->pull('input:class'),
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
            />

            @if ($clearable || $copyable || $viewable || $stepper)
                <x-slot:append>
                    {{ $append ?? '' }}

                    @if ($clearable)
                        <tk:clearable
                            :attributes="$attributes->prefixed('clearable:')"
                            :$size
                            :label="TALLKit::stringOr($clearable)"
                        />
                    @endif

                    @if ($copyable)
                        <tk:copyable
                            :attributes="$attributes->prefixed('copyable:')"
                            :$size
                            :label="TALLKit::stringOr($copyable)"
                        />
                    @endif

                    @if ($viewable)
                        <tk:input.viewable
                            :attributes="$attributes->prefixed('viewable:')"
                            :$size
                            :label="TALLKit::stringOr($viewable)"
                        />
                    @endif

                    @if ($stepper)
                        <tk:input.stepper
                            :attributes="$attributes->prefixed('stepper:')"
                            :$size
                        />
                    @endif
                </x-slot:append>
            @endif
        </tk:field.control>
    </tk:field.wrapper>
@endif
