@props([
    'size' => null,
    'variant' => null,
    'align' => null,
    'label' => null,
    'description' => null,
    'value' => null,
])
@php
    $variant = in_array($variant, ['cards', 'segmented'], true) ? $variant : null;
    [$name, $fieldName, $label, , $invalid, $wireModel, $groupId] = $attributes->fieldContext(label: $label);
    $value = TALLKit::optionValue($value);

    $optionId = fn ($value) => $groupId.'-'.TALLKit::idPart($value);
    // The group's binding goes on each option, whole: on the fieldset it checks nothing and loses its modifiers.
    $modelAttributes = $attributes->whereStartsWith(['wire:model', 'x-model'])->getAttributes() ?: array_filter(['wire:model' => $wireModel]);
    $options = TALLKit::parseOptions(attributes: $attributes);
    $required = $attributes->isEnabled('required') ?: null;
    $errorId = $fieldName && TALLKit::hasError($fieldName, TALLKit::fieldErrorBag($groupId)) ? $groupId.'-error' : null;

    $segments = TALLKit::choiceSegments($options);

    // The slot's options go first, in the wrapper of the first ungrouped options, or in one of their own.
    if (TALLKit::rendersSlot($slot) && ($segments === [] || $segments[0]['heading'] !== null)) {
        array_unshift($segments, ['heading' => null, 'options' => []]);
    }
@endphp
@if (TALLKit::rendersSlot($slot) || filled($options))
    <tk:fieldset
        :$label
        :$size
        :attributes="$attributes->withProps(get_defined_vars(), ['description' => null])->whereDoesntStartWith(['heading:', 'radio:', 'options:', 'error:', 'wire:model', 'x-model'])->except('required')
            ->classes('[&_[data-tallkit-heading]]:mb-2 [&>[data-tallkit-heading]:not(:first-of-type)]:pt-2')
        "
        :aria-describedby="$errorId"
    >
        @foreach ($segments as $segment)
            @if ($segment['heading'] !== null)
                <tk:heading
                    :attributes="$attributes->prefixed('heading:')"
                    :size="TALLKit::shiftSize(size: $size)"
                    :label="$segment['heading']"
                />
            @endif

            @if ($variant)
                <div {{ $attributes->prefixed('options:')->withDataKey($variant === 'segmented' ? 'segmented' : null)->classes(TALLKit::choiceGroupClasses($variant)) }}>
            @endif

            @if ($loop->first)
                {{ $slot }}
            @endif

            @foreach ($segment['options'] as $optionItemValue => $optionItemLabel)
                <tk:radio
                    :attributes="$attributes->prefixed('radio:')
                        ->wireKey($optionId($optionItemValue))
                        ->merge($modelAttributes, false)
                    "
                    :label="$optionItemLabel"
                    :value="$optionItemValue"
                    :checked="(string) $optionItemValue === (string) $value"
                    :show-error="false"
                    :$invalid
                    :$required
                    :id="$optionId($optionItemValue)"
                    :name="$name ?? $groupId"
                    :$size
                    :$align
                />
            @endforeach

            @if ($variant)
                </div>
            @endif
        @endforeach

        <tk:error
            :attributes="$attributes->prefixed('error:')"
            :id="$groupId.'-error'"
            :bag="TALLKit::fieldErrorBag($groupId)"
            :name="$fieldName"
            :$size
        />
    </tk:fieldset>
@endif
