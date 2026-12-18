@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'trigger' => null,
    'multiple' => null,
    'interval' => null,
    'min' => null,
    'max' => null,
    'unavailable' => null,
    'openTo' => null,
    'format' => null,
    'locale' => null,
    'dropdown' => null,
])
@php
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $value = TALLKit::fieldOldValue($fieldName, $value);

    $value = TALLKit::fieldDateValue($value, 'H:i');
    $min = TALLKit::fieldDateValue($min, 'H:i');
    $max = TALLKit::fieldDateValue($max, 'H:i');
    $unavailable = TALLKit::fieldDateValue($unavailable, 'H:i');
    $openTo = TALLKit::fieldDateValue($openTo, 'H:i');
    $locale = TALLKit::resolveLocale($locale);

    $disabled = $attributes->isEnabled('disabled');
    $readonly = $attributes->isEnabled('readonly');
    $placeholderText = TALLKit::translate(TALLKit::stringValue($placeholder, 'Select time'));
    $describedBy = TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError);
@endphp
<tk:field.wrapper
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())"
>
    <div
        wire:ignore
        x-data="timePicker({{
            Js::from([
                'value' => $value,
                'multiple' => (bool) $multiple,
                'format' => $format,
                'locale' => $locale,
                'interval' => max(1, (int) ($interval ?? 30)),
                'min' => $min,
                'max' => $max,
                'unavailable' => $unavailable,
                'openTo' => $openTo,
                'trigger' => $dropdown === false ? 'input' : $trigger,
            ])
        }})"
        {{
            $attributes->prefixed('picker:')
                ->merge(['wire:key' => $attributes->get('wire:key')])
                ->classes('contents')
        }}
    >
        <tk:field.control
            :$size
            :attributes="$attributes->withFieldControlProps(get_defined_vars())
                ->classes(
                    'tallkit-control-wrapper-expanded',
                    TALLKit::roundedSize(size: $size, mode: 'large'),
                    TALLKit::controlFocusRingNested(color: $color, expanded: true),
                )"
            icon="mdi:clock-outline"
            :icon:size="TALLKit::adjustSize(size: $size)"
            :iconTrailing="$dropdown === false ? null : 'mdi:chevron-down'"
            :icon-trailing:size="TALLKit::adjustSize(size: $size)"
        >
            <input
                type="hidden"
                {{
                    $attributes
                        ->dataKey('time-picker')
                        ->merge([
                            'name' => $name,
                            'value' => TALLKit::unlessLivewire(is_array($value) ? implode(',', $value) : $value, $attributes, $wireModel),
                            'wire:model' => $wireModel,
                        ])
                        ->withoutFieldPrefixes([
                            'picker:', 'trigger:', 'placeholder:', 'formatted:', 'popover:', 'list:', 'slot:',
                        ])
                        ->except(['class', 'wire:key'])
                }}
            />

            @if ($trigger === 'input' || $dropdown === false)
                <input
                    {{
                        $attributes->prefixed('trigger:')
                            ->dataKey('input')
                            ->dataKey('control')
                            ->dataKey('group-target')
                            ->touchTarget($touch)
                            ->merge([
                                'type' => 'text',
                                'role' => $dropdown === false ? null : 'combobox',
                                'aria-haspopup' => $dropdown === false ? null : 'listbox',
                                'autocomplete' => 'off',
                                'id' => $id,
                                'placeholder' => $placeholderText,
                                'aria-describedby' => $describedBy,
                                ...TALLKit::fieldInvalidAttributes($invalid),
                                'aria-readonly' => $readonly ? 'true' : null,
                                'disabled' => $disabled ?: null,
                                'readonly' => ($multiple || $readonly) ?: null,
                            ])
                            ->classes(
                                'tallkit-field-control-base w-full',
                                TALLKit::fontSize(size: $size, mode: 'large'),
                                TALLKit::height(size: $size),
                                TALLKit::paddingStart(size: $size, mode: 'large'),
                                TALLKit::paddingEnd(size: $size, mode: 'large'),
                            )
                    }}
                    @if ($multiple)
                        x-bind:value="formatted() ?? ''"
                    @else
                        x-model="typed"
                        x-mask:dynamic="maskPattern()"
                        @focus="typing = true"
                        @keydown.enter.prevent="confirmTyped()"
                        @blur="onFieldBlur($event)"
                    @endif
                />
            @else
                <tk:button
                    :attributes="$attributes->prefixed('trigger:')
                        ->dataKey('control')
                        ->merge(TALLKit::fieldInvalidAttributes($invalid))
                        ->classes(
                            '
                                [:where(&)]:w-full
                                [:where(&)]:justify-start
                                [:where(&)]:font-normal
                            ',
                            TALLKit::neutralText(prefix: '[:where(&)]:'),
                            TALLKit::neutralText(prefix: 'hover:[:where(&)]:'),
                            TALLKit::height(size: $size),
                            TALLKit::paddingInline(size: $size, mode: 'large'),
                            TALLKit::fontSize(size: $size, mode: 'large'),
                        )
                    "
                    variant="none"
                    :$touch
                    :$id
                    :aria-labelledby="TALLKit::hasContent($label) ? $id.'-label '.$id.'-value' : null"
                    :aria-describedby="$describedBy"
                    :aria-readonly="$readonly ? 'true' : null"
                    :$disabled
                    :$size
                >
                    <span
                        x-show="! formatted()"
                        {{
                            $attributes->prefixed('placeholder:')
                                ->classes('min-w-0 flex-1 truncate text-start', TALLKit::neutralText(variant: 'muted'))
                        }}
                    >{{ $placeholderText }}</span>
                    <span
                        x-show="formatted()"
                        x-text="formatted()"
                        {{
                            $attributes->prefixed('formatted:')
                                ->merge(['id' => $id.'-value'])
                                ->classes('min-w-0 flex-1 line-clamp-1 whitespace-normal text-start')
                        }}
                    ></span>
                </tk:button>
            @endif
        </tk:field.control>

        @unless ($dropdown === false)
            <tk:popover
                :attributes="$attributes->prefixed('popover:')->classes('p-0')"
                :$size
                animation="none"
                :keep-open="(bool) $multiple"
            >
                <div
                    role="listbox"
                    aria-multiselectable="{{ $multiple ? 'true' : 'false' }}"
                    @keydown="moveSlotFocus($event)"
                    {{
                        $attributes->prefixed('list:')
                            ->classes('p-1 space-y-0.5')
                            ->merge(['aria-label' => __('Time')])
                    }}
                >
                    <template
                        x-for="slot in slots()"
                        :key="slot"
                    >
                        <tk:button
                            :attributes="$attributes->prefixed('slot:')
                                ->classes(
                                    '
                                        w-full justify-center tabular-nums

                                        [&[data-unavailable]]:disabled:opacity-40
                                        [&[data-unavailable]]:disabled:line-through
                                    '
                                )
                            "
                            variant="ghost"
                            :size="$size"
                            role="option"
                            tabindex="-1"
                            ::data-slot="slot"
                            ::aria-selected="isSelected(slot)"
                            ::data-active="isSelected(slot)"
                            ::data-unavailable="isTimeDisabled(slot)"
                            ::disabled="isTimeDisabled(slot)"
                            @click="select(slot)"
                        >
                            <span x-text="formatSlot(slot)"></span>
                        </tk:button>
                    </template>
                </div>
            </tk:popover>
        @endunless
    </div>
    {{-- Outside wire:ignore, so each Livewire update brings them. --}}
    <script
        type="application/json"
        {{ TALLKit::dataKey('options') }}
    >
        {!! Illuminate\Support\Js::encode(['min' => $min, 'max' => $max, 'unavailable' => $unavailable]) !!}
    </script>
</tk:field.wrapper>
