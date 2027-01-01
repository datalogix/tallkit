@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'format' => null,
    'private' => null,
    'charset' => null,
    'submit' => null,
])
@php
    $boxPlaceholder = TALLKit::stringOr($placeholder);
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());

    $format ??= str_repeat(match ($charset) {
        'alpha' => 'A', 'alphanumeric' => '*', default => '9'
    }, 6);
    $groups = explode('-', $format);
    $digitCount = strlen(str_replace('-', '', $format));
    $digitIndex = 0;
    $labelling = ['aria-label', 'aria-labelledby'];
    $groupName = match (true) {
        TALLKit::hasAriaName($attributes) => $attributes->only($labelling)->translateAriaLabel()->getAttributes(),
        TALLKit::hasContent($label) => ['aria-labelledby' => TALLKit::fieldLabelId($id)],
        default => ['aria-label' => __('One-time passcode')],
    };
@endphp
{{-- The label names a group, which a <label for> can't target: a span, whose click the group takes (see label.js). --}}
<tk:field.wrapper
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())->merge(['label:as' => 'span'])"
>
    <div
        wire:ignore
        x-data="otp({{ Js::from($submit) }}, {{ Js::from(__('Digit :n of :total')) }})"
        role="group"
        dir="ltr"
        id="{{ $id }}"
        {{
            $attributes->whereStartsWith('wire:')
                ->whereDoesntStartWith('wire:model')
                ->merge([
                    'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                    ...$groupName,
                ])
        }}
    >
        <input
            type="hidden"
            {{
                $attributes->prefixed('hidden:')
                    ->withDataKey('otp-field')
                    ->merge([
                        'name' => $name,
                        'value' => TALLKit::unlessWireModel($value, $attributes, $wireModel),
                    ])
                // The code's binding goes here, whole, or it never reaches its property.
                    ->merge($attributes->whereStartsWith(['wire:model', 'x-model'])->getAttributes() ?: array_filter(['wire:model' => $wireModel]), false)
            }}
        />

        <tk:field.control
            :$size
            :attributes="$attributes->withFieldControlProps(get_defined_vars())
                ->classes(
                    'w-fit max-w-full flex items-center isolate',
                    TALLKit::gap(size: $size),
                )
            "
        >
            @if (TALLKit::hasContent($slot))
                {{ $slot }}
            @elseif (count($groups) > 1)
                @foreach ($groups as $group)
                    <tk:otp.group>
                        @for ($i = 0; $i < strlen($group); $i++)
                            {{-- Counted here: inside a bound attribute, ++ runs twice. --}}
                            @php($digitIndex++)
                            <tk:otp.input
                                :attributes="$attributes->whereDoesntStartWith(['wire:', 'x-model', 'hidden:'])->except([...$labelling, 'class', ...($digitIndex === 1 ? [] : ['autofocus'])])"
                                :$invalid
                                :$size
                                :$color
                                :$private
                                :placeholder="$boxPlaceholder"
                                :aria-label="TALLKit::translated(__('Digit :n of :total', ['n' => $digitIndex, 'total' => $digitCount]))"
                                :first="$digitIndex === 1"
                                :total="$digitCount"
                                :charset="match (strtoupper($group[$i])) {
                                    'A' => 'alpha',
                                    '9' => 'numeric',
                                    default => 'alphanumeric',
                                }"
                            />
                        @endfor
                    </tk:otp.group>

                    @unless ($loop->last)
                        <tk:otp.separator :$size />
                    @endunless
                @endforeach
            @else
                @for ($i = 0; $i < strlen($format); $i++)
                    {{-- Counted here: inside a bound attribute, ++ runs twice. --}}
                    @php($digitIndex++)
                    <tk:otp.input
                        :attributes="$attributes->whereDoesntStartWith(['wire:', 'x-model', 'hidden:'])->except([...$labelling, 'class', ...($digitIndex === 1 ? [] : ['autofocus'])])"
                        :$invalid
                        :$size
                        :$color
                        :$private
                        :placeholder="$boxPlaceholder"
                        :aria-label="TALLKit::translated(__('Digit :n of :total', ['n' => $digitIndex, 'total' => $digitCount]))"
                        :first="$digitIndex === 1"
                        :total="$digitCount"
                        :charset="match (strtoupper($format[$i])) {
                            'A' => 'alpha',
                            '9' => 'numeric',
                            default => 'alphanumeric',
                        }"
                    />
                @endfor
            @endif
        </tk:field.control>
    </div>
</tk:field.wrapper>
