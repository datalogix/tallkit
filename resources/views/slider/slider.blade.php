@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'ticks' => null,
    'showValue' => null,
])
@php
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $value = TALLKit::fieldOldValue($fieldName, $value);
    $hasControl = TALLKit::hasContent($prepend, $icon, $append, $loading, $iconTrailing, $kbd) || $attributes->has('class');
@endphp
<tk:field.wrapper
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())->except(['prefix', 'suffix'])"
    :prefix="false"
    :suffix="false"
>
    @if ($showValue)
        <x-slot:labelAppend>
            {{ $labelAppend ?? '' }}

            <span
                {{ TALLKit::dataKey('slider-value') }}="{{ $id }}"
                wire:ignore
                aria-hidden="true"
                {{ $attributes->prefixed('value:')->classes(TALLKit::fontSize(size: TALLKit::shiftSize(size: $size)), TALLKit::neutralText(variant: 'subtle'), 'tabular-nums') }}
            >{{ $value }}</span>
        </x-slot:labelAppend>
    @endif

    <tk:field.control
        :$size
        :attributes="$attributes->withFieldControlProps(get_defined_vars())
            ->when(
                $hasControl,
                fn ($attrs) => $attrs->classes(
                    '
                        flex
                        items-center
                        gap-x-3
                        [&_[data-tallkit-field-control-prepend]]:ps-0
                        [&_[data-tallkit-field-control-append]]:pe-0
                    '
                )
            )
        "
    >
        <div
            x-data="slider"
            {{
                $attributes->prefixed('slider:')
                    ->merge(['wire:key' => $attributes->get('wire:key')])
                    ->classes('w-full block space-y-1.5')
            }}
        >
            <input
                type="range"
                {{
                    $attributes
                        ->withDataKey('slider')
                        ->withDataKey('control')
                        ->withDataKey('group-target')
                        ->merge([
                            'name' => $name,
                            'id' => $id,
                            'value' => TALLKit::unlessWireModel($value, $attributes, $wireModel),
                            'wire:model' => $wireModel,
                            'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                            'aria-readonly' => $attributes->isEnabled('readonly') ? 'true' : null,
                            ...TALLKit::fieldInvalidAttributes($invalid),
                        ])
                        ->withoutFieldPrefixes(['slider:', 'ticks:', 'tick:', 'value:'])
                        // A range input does not take readonly: aria-readonly marks it, and the script blocks the changes.
                        ->except(['class', 'wire:key', 'readonly'])
                        ->classes(
                            '
                    [--range-active:rgb(0_0_0_/_.8)]
                    dark:[--range-active:rgb(255_255_255)]

                    [--range-base:rgb(0_0_0_/_.1)]
                    dark:[--range-base:rgb(255_255_255_/_.1)]

                    relative
                    flex-1
                    peer
                    block
                    w-full
                    appearance-none
                    [print-color-adjust:exact]

                    bg-[var(--range-base)]

                    text-zinc-700
                    dark:text-zinc-300

                    border
                    border-zinc-400
                    dark:border-white/20
                    shadow-xs

                    tallkit-control-invalid-border
                    tallkit-control-disabled

                    outline-none

                    focus-visible:[&::-webkit-slider-thumb]:outline-2
                    focus-visible:[&::-webkit-slider-thumb]:outline-solid
                    focus-visible:[&::-webkit-slider-thumb]:outline-offset-0
                    focus-visible:[&::-webkit-slider-thumb]:ring-2

                    focus-visible:[&::-moz-range-thumb]:outline-2
                    focus-visible:[&::-moz-range-thumb]:outline-solid
                    focus-visible:[&::-moz-range-thumb]:outline-offset-0
                    focus-visible:[&::-moz-range-thumb]:ring-2

                    before:absolute
                    before:inset-y-0
                    before:start-0
                    before:w-[var(--range-percent)]
                    before:bg-[var(--range-active)]
                    before:pointer-events-none
                    before:content-[\'\']
                    before:z-0

                    disabled:before:opacity-0
                    data-low:before:rounded-e-none!

                    [&::-webkit-slider-thumb]:relative
                    [&::-webkit-slider-thumb]:z-10
                    [&::-webkit-slider-thumb]:appearance-none
                    [&::-webkit-slider-thumb]:border
                    [&::-webkit-slider-thumb]:border-zinc-400
                    dark:[&::-webkit-slider-thumb]:border-white/20
                    [&::-webkit-slider-thumb]:size-5
                    [&::-webkit-slider-thumb]:bg-white
                    [&::-webkit-slider-thumb]:rounded-full
                    [&::-webkit-slider-thumb]:shadow
                    [&::-webkit-slider-thumb]:transition-colors
                    [&::-webkit-slider-thumb]:duration-150

                    [&::-moz-range-thumb]:relative
                    [&::-moz-range-thumb]:z-10
                    [&::-moz-range-thumb]:appearance-none
                    [&::-moz-range-thumb]:border
                    [&::-moz-range-thumb]:border-zinc-400
                    dark:[&::-moz-range-thumb]:border-white/20
                    [&::-moz-range-thumb]:size-5
                    [&::-moz-range-thumb]:bg-white
                    [&::-moz-range-thumb]:rounded-full
                    [&::-moz-range-thumb]:shadow
                    [&::-moz-range-thumb]:transition-colors
                    [&::-moz-range-thumb]:duration-150
                    ',
                            TALLKit::height(size: $size, mode: 'smallest'),
                            TALLKit::fontSize(size: $size, mode: 'large'),
                            TALLKit::roundedSize(size: $size, mode: 'large', after: null, before: true),
                            match ($size) {
                                'xs' => '[&::-webkit-slider-thumb]:size-3.5 [&::-moz-range-thumb]:size-3.5',
                                'sm' => '[&::-webkit-slider-thumb]:size-4 [&::-moz-range-thumb]:size-4',
                                default => '[&::-webkit-slider-thumb]:size-4.5 [&::-moz-range-thumb]:size-4.5',
                                'lg' => '[&::-webkit-slider-thumb]:size-5 [&::-moz-range-thumb]:size-5',
                                'xl' => '[&::-webkit-slider-thumb]:size-5.5 [&::-moz-range-thumb]:size-5.5',
                                '2xl' => '[&::-webkit-slider-thumb]:size-6 [&::-moz-range-thumb]:size-6',
                                '3xl' => '[&::-webkit-slider-thumb]:size-6.5 [&::-moz-range-thumb]:size-6.5',
                            },
                            match ($color) {
                                'accent' => '
                                    focus-visible:[&::-webkit-slider-thumb]:outline-[var(--color-accent)]
                                    focus-visible:[&::-webkit-slider-thumb]:ring-[var(--color-accent)]/20
                                    focus-visible:[&::-moz-range-thumb]:outline-[var(--color-accent)]
                                    focus-visible:[&::-moz-range-thumb]:ring-[var(--color-accent)]/20
                                ',
                                default => TALLKit::sliderFocusRing(color: $color) ?? '
                    focus-visible:[&::-webkit-slider-thumb]:outline-focus
                    focus-visible:[&::-webkit-slider-thumb]:ring-focus/20
                    focus-visible:[&::-moz-range-thumb]:outline-focus
                    focus-visible:[&::-moz-range-thumb]:ring-focus/20
                    ',
                            },
                            match (true) {
                                $color === 'accent' => '[--range-active:var(--color-accent)] dark:[--range-active:var(--color-accent)]',
                                TALLKit::isColor($color) => 'tallkit-color-'.$color.' [--range-active:var(--tallkit-ring)] dark:[--range-active:var(--tallkit-ring)]',
                                default => null,
                            },
                        )
                }}
            />

            @if (TALLKit::hasContent($slot) || $ticks)
                <div {{
                    $attributes->prefixed('ticks:')
                        ->withDataKey('slider-ticks')
                        ->classes('flex justify-between data-positioned:grid data-positioned:grid-cols-1')
                }}>
                    @foreach (collect($ticks) as $tick)
                        <tk:slider.tick
                            :attributes="TALLKit::attributesMerge($attributes->prefixed('tick:'), TALLKit::attributesFromItem($tick))"
                            :$size
                        />
                    @endforeach

                    {{ $slot }}
                </div>
            @endif
        </div>
    </tk:field.control>
</tk:field.wrapper>
