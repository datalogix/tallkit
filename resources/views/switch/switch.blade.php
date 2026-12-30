@props([
    ...TALLKit::fieldProps(),
    'align' => null,
    'checked' => null,
    'iconOn' => null,
    'iconOff' => null,
    'labelOn' => null,
    'labelOff' => null,
    'group' => null,
    'loading' => null,
    'loadingDelay' => null,
    'loadingMinDuration' => null,
])
@php
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $checked = is_array($checked) ? in_array($value, $checked) : (bool) $checked;
    $checked = TALLKit::fieldOldChecked($fieldName, $checked, $value);
    $hasStateLabel = TALLKit::hasContent($labelOn, $labelOff);

    $liveModel = TALLKit::livewireLiveModel($attributes);
    $hasWireChange = $attributes->whereStartsWith('wire:change')->isNotEmpty();

    $loading ??= $hasWireChange || $liveModel !== null;
    $loadingAction = $hasWireChange ? $attributes->whereStartsWith('wire:change')->first() : null;
@endphp
<tk:field.wrapper
    :inline="! $hasStateLabel"
    :$align
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())->except('label')"
    :label="TALLKit::hasContent($slot) ? $slot : $label"
>
    @if ($hasStateLabel)
        <div {{
            $attributes->prefixed('state-group:')
                ->classes([
                    'flex items-center has-[input:disabled]:cursor-not-allowed',
                    '[&_.label-checked]:hidden [&_.label-unchecked]:inline has-[input:checked]:[&_.label-checked]:inline has-[input:checked]:[&_.label-unchecked]:hidden',
                    TALLKit::gap(size: $size, mode: 'small'),
                ])
        }}>
    @endif
    <label
        {{
            $attributes->prefixed('control:')
                ->withDataKey('control')
                ->merge([
                    'x-data' => $loading ? 'toggle('.Js::from(array_filter([
                        'action' => $loadingAction,
                        'model' => $liveModel,
                        'delay' => $loadingDelay,
                        'minDuration' => $loadingMinDuration,
                    ], fn ($value) => $value !== null)).')' : null,
                    'disabled' => $attributes->isEnabled('disabled') ?: null,
                ])
                ->classes(
                    '
                        tallkit-control-transition
                        tallkit-control-focus-ring-self
                        tallkit-control-invalid-ring-self

                        rounded-full
                        inline-flex
                        relative
                        overflow-hidden
                        [print-color-adjust:exact]

                        bg-zinc-300
                        dark:bg-transparent

                        ring
                        ring-zinc-300
                        dark:ring-white/20

                        has-[input:not(:disabled)]:hover:opacity-80
                        dark:has-[input:not(:disabled)]:hover:opacity-80

                        has-[input:disabled]:opacity-20
                        has-[input:disabled:checked]:opacity-10

                        dark:has-[input:disabled]:opacity-30
                        dark:has-[input:disabled:checked]:opacity-20

                        has-[input:disabled]:cursor-not-allowed
                    ',
                    TALLKit::sizeScaleClass(size: $size, name: 'w', values: ['8', '10', '12', '14', '16', '18', '22']),
                    TALLKit::sizeScaleClass(size: $size, name: 'h', values: ['5', '6', '7', '8', '9', '10', '12']),
                    TALLKit::iconSize(size: $size),
                    match ($color) {
                        'accent' => '
                            has-[input:checked]:bg-[var(--color-accent)]
                            has-[input:checked]:[&_span]:bg-[var(--color-accent-foreground)]
                            has-[input:checked]:[&_span]:text-[var(--color-accent-content)]
                        ',
                        // Light in dark mode: the white thumb turns dark, as on the neutral switch.
                        'inverse' => TALLKit::checkedBackground(color: $color, wrapped: true).' dark:has-[input:checked]:[&_span]:bg-zinc-800',
                        default => TALLKit::checkedBackground(color: $color, wrapped: true)
                        ?? 'has-[input:checked]:bg-zinc-800 dark:has-[input:checked]:bg-white dark:has-[input:checked]:[&_span]:bg-zinc-800',
                    },
                )
        }}
    >
        <input
            @checked($checked)
            type="checkbox"
            role="switch"
            {{
                $attributes
                    ->withDataKey('switch')
                    ->translateAriaLabel()
                    ->merge([
                        'name' => $name,
                        'id' => $id,
                        'value' => $value,
                        'wire:model' => $wireModel,
                        TALLKit::dataKey(name: 'switch-group') => $group,
                        // The state text is aria-hidden, so the name stays the same when the state changes.
                        'aria-label' => match (true) {
                            $hasStateLabel => TALLKit::plainText($slot, $label) ?: __('Switch'),
                            TALLKit::hasContent($slot, $label), $attributes->has('aria-labelledby') => null,
                            default => __('Switch'),
                        },
                        'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                        ...TALLKit::fieldInvalidAttributes($invalid),
                    ])
                    ->withoutFieldPrefixes([
                        'icon-on:', 'icon-off:', 'state:', 'state-group:', 'label-checked:', 'label-unchecked:',
                    ])
                    ->classes('sr-only peer')
            }}
        />
        <span
            aria-hidden="true"
            {{
                $attributes->prefixed('icon:')
                    ->classes(
                        '
                            bg-white
                            absolute
                            top-1
                            start-1
                            rounded-full
                            shadow-sm
                            pointer-events-none

                            tallkit-control-transition

                            flex
                            items-center
                            justify-center

                            peer-checked:translate-x-full
                            rtl:peer-checked:-translate-x-full
                            peer-active:scale-95
                            peer-checked:shadow-md

                            [&_.checked]:hidden
                            [&_.unchecked]:inline
                            peer-checked:[&_.checked]:inline
                            peer-checked:[&_.unchecked]:hidden

                            [:where(&)]:text-zinc-800
                        ',
                        TALLKit::sizeScaleClass(size: $size, name: 'size', values: ['3', '4', '5', '6', '7', '8', '10']),
                    )
            }}
        >
            @if ($iconOn)
                <tk:icon
                    :$size
                    :icon="$iconOn"
                    :attributes="$attributes->prefixed('icon-on:')
                        ->classes('checked')
                        ->when($loading, fn ($attrs) => $attrs->merge(['x-show' => '!busy']))
                    "
                />
            @endif

            @if ($iconOff)
                <tk:icon
                    :$size
                    :icon="$iconOff"
                    :attributes="$attributes->prefixed('icon-off:')
                        ->classes('unchecked')
                        ->when($loading, fn ($attrs) => $attrs->merge(['x-show' => '!busy']))
                    "
                />
            @endif

            @if ($loading)
                <tk:loading
                    :attributes="$attributes->prefixed('loading:')"
                    x-show="busy"
                    x-cloak
                    :size="TALLKit::shiftSize(size: $size)"
                    :announce="false"
                />
            @endif
        </span>
    </label>
    @if ($hasStateLabel)
        <label {{
            $attributes->prefixed('state:')
                ->merge([
                    'for' => $id,
                    'aria-hidden' => 'true',
                ])
                ->classes(
                    'cursor-pointer select-none',
                    TALLKit::fontSize(size: $size),
                )
        }}>
            <tk:element
                :attributes="$attributes->prefixed('label-checked:')->classes('label-checked')"
                :label="$labelOn"
            />
            <tk:element
                :attributes="$attributes->prefixed('label-unchecked:')->classes('label-unchecked')"
                :label="$labelOff"
            />
        </label>
        </div>
    @endif
</tk:field.wrapper>
