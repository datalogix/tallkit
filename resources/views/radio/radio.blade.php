@props([
    ...TALLKit::fieldProps(),
    'align' => null,
    'checked' => null,
])
@php
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $checked = is_array($checked) ? in_array($value, $checked) : (bool) $checked;
    $checked = TALLKit::fieldOldChecked($fieldName, $checked, $value);
@endphp
<tk:field.wrapper
    inline
    :$align
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())->except('label')"
    :label="TALLKit::hasContent($slot) ? $slot : $label"
>
    <div
        {{ $attributes->only('disabled')->withDataKey('control') }}
        {{
            $attributes->prefixed('control:')
                ->classes(
                    'flex outline-offset-2 relative',
                    TALLKit::widthHeight(size: $size),
                )
        }}
    >
        <input
            @checked($checked)
            type="radio"
            {{
                $attributes
                    ->withDataKey('radio')
                    ->translateAriaLabel()
                    ->merge([
                        'name' => $name,
                        'id' => $id,
                        'value' => $value,
                        'wire:model' => $wireModel,
                        'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                        ...TALLKit::fieldInvalidAttributes($invalid),
                        'aria-label' => TALLKit::hasContent($label, $slot) || $attributes->has('aria-labelledby') ? null : __('Radio'),
                    ])
                    ->withoutFieldPrefixes(['icon-area:'])
                    ->classes(
                        '
                            tallkit-control-transition
                            tallkit-control-surface-strong
                            tallkit-control-invalid-border
                            tallkit-control-disabled
                            tallkit-control-focus-ring

                            rounded-full
                            peer
                            shrink-0
                            size-full
                            appearance-none
                            [print-color-adjust:exact]

                            checked:shadow-none
                            checked:not-[data-invalid]:border-none
                            checked:disabled:opacity-30
                            dark:checked:disabled:opacity-20

                            enabled:hover:border-zinc-400
                            dark:enabled:hover:border-white/30
                        ',
                        match ($color) {
                            'accent' => 'checked:bg-[var(--color-accent)]',
                            default => TALLKit::checkedBackground(color: $color) ?? 'checked:bg-zinc-800 dark:checked:bg-white',
                        },
                    )
            }}
        />

        <div
            {{
                $attributes->prefixed('icon-area:')
                    ->classes(
                        '
                            absolute
                            pointer-events-none
                            size-full

                            transition-opacity
                            duration-200
                            ease-out
                            motion-reduce:transition-none

                            flex
                            justify-center
                            items-center

                            opacity-0
                            peer-checked:opacity-100
                        '
                    )
            }}
        >
            <div
                {{
                    $attributes->prefixed('icon:')->classes(
                        'rounded-full',
                        TALLKit::widthHeight(size: $size, mode: 'smallest'),
                        match (true) {
                            $color === 'accent' => 'bg-[var(--color-accent-foreground)]',
                            TALLKit::isColor(color: $color) => TALLKit::checkedDot(color: $color),
                            default => 'bg-white dark:bg-zinc-700',
                        },
                    )
                }}
            ></div>
        </div>
    </div>
</tk:field.wrapper>
