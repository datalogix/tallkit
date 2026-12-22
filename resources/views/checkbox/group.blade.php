@props([
    'size' => null,
    'variant' => null,
    'align' => null,
    'label' => null,
    'description' => null,
    'iconOn' => null,
    'iconOff' => null,
    'group' => null,
    'value' => null,
])
@php
    $variant = in_array($variant, ['cards'], true) ? $variant : null;
    [$name, $fieldName, $label, , $invalid, , $groupId] = $attributes->fieldContext(label: $label);

    $optionId = fn ($value) => $groupId.'-'.TALLKit::idPart($value);
    // The group's binding goes on each option, whole: on the fieldset it checks nothing and loses its modifiers.
    $modelAttributes = $attributes->whereStartsWith(['wire:model', 'x-model'])->getAttributes();
    $options = TALLKit::parseOptions(attributes: $attributes);
    $optionName = $name && ! str_ends_with($name, '[]') ? $name.'[]' : $name;
    $checkedValues = $value === null ? null : array_map('strval', Arr::wrap(TALLKit::optionValue($value)));
    $isChecked = fn ($optionValue) => $checkedValues === null ? null : in_array((string) $optionValue, $checkedValues, true);
    $errorId = $fieldName && filled(TALLKit::errorMessage(name: $fieldName, bag: TALLKit::fieldErrorBag($groupId))) ? $groupId.'-error' : null;
@endphp
@if ($slot->hasActualContent() || filled($options))
    <tk:fieldset
        :$label
        :$size
        :attributes="$attributes->withProps(get_defined_vars(), ['description' => null])->whereDoesntStartWith(['heading:', 'checkbox:', 'options:', 'error:', 'wire:model', 'x-model'])
            ->classes('[&_[data-tallkit-heading]]:mb-2 [&>[data-tallkit-heading]:not(:first-of-type)]:pt-2')
        "
        :aria-describedby="$errorId"
    >
        @if ($variant)
            <div {{ $attributes->prefixed('options:')->classes(TALLKit::choiceGroupClasses($variant)) }}>
        @endif

        {{ $slot }}

        @foreach ($options as $optionItemValue => $optionItemLabel)
            @if (is_array($optionItemLabel))
                <tk:heading
                    :attributes="$attributes->prefixed('heading:')"
                    :label="$optionItemValue"
                    :size="TALLKit::adjustSize(size: $size)"
                />

                @foreach ($optionItemLabel as $optionItemGroupValue => $optionItemGroupLabel)
                    <tk:checkbox
                        :attributes="$attributes->prefixed('checkbox:')
                            ->wireKey($optionId($optionItemGroupValue))
                            ->merge($modelAttributes, false)
                        "
                        :label="$optionItemGroupLabel"
                        :value="$optionItemGroupValue"
                        :checked="$isChecked($optionItemGroupValue)"
                        :show-error="false"
                        :$invalid
                        :id="$optionId($optionItemGroupValue)"
                        :name="$optionName"
                        :$size
                        :$align
                        :$iconOn
                        :$iconOff
                        :$group
                    />
                @endforeach
            @else
                <tk:checkbox
                    :attributes="$attributes->prefixed('checkbox:')
                        ->wireKey($optionId($optionItemValue))
                        ->merge($modelAttributes, false)
                    "
                    :label="$optionItemLabel"
                    :value="$optionItemValue"
                    :checked="$isChecked($optionItemValue)"
                    :show-error="false"
                    :$invalid
                    :id="$optionId($optionItemValue)"
                    :name="$optionName"
                    :$size
                    :$align
                    :$iconOn
                    :$iconOff
                    :$group
                />
            @endif
        @endforeach

        @if ($variant)
            </div>
        @endif

        <tk:error
            :attributes="$attributes->prefixed('error:')"
            :id="$groupId.'-error'"
            :bag="TALLKit::fieldErrorBag($groupId)"
            :name="$fieldName"
            :$size
        />
    </tk:fieldset>
@endif
