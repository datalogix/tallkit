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
    $required = $attributes->isEnabled('required') && ! $readonly;
    $placeholderText = TALLKit::plainText($placeholder, 'Select time');
    $describedBy = TALLKit::describedBy($attributes->get('aria-describedby'), TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError));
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
                ...(($trigger === 'input' || $dropdown === false) && ! $multiple ? [
                    'patternLetters' => ['hour' => __('hh'), 'minute' => __('mm')],
                    'typedMessages' => ['invalid' => __('Enter a valid time.'), 'unavailable' => __('This time is not available.')],
                ] : []),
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
            :icon:size="TALLKit::shiftSize(size: $size)"
            :iconTrailing="$dropdown === false ? null : 'mdi:chevron-down'"
            :icon-trailing:size="TALLKit::shiftSize(size: $size)"
        >
            <input
                type="hidden"
                {{
                    $attributes
                        ->withDataKey('time-picker')
                        ->merge([
                            'name' => $name,
                            'value' => TALLKit::unlessWireModel(is_array($value) ? implode(',', $value) : $value, $attributes, $wireModel),
                            'wire:model' => $wireModel,
                        ])
                        ->withoutFieldPrefixes([
                            'picker:', 'trigger:', 'placeholder:', 'formatted:', 'popover:', 'list:', 'slot:',
                        ])
                        ->except(['class', 'wire:key', 'aria-describedby'])
                }}
            />

            @if (($trigger !== 'input' && $dropdown !== false) || $multiple)
                <input
                    type="text"
                    tabindex="-1"
                    aria-hidden="true"
                    autocomplete="off"
                    class="sr-only"
                    {{ TALLKit::dataKey('required-proxy') }}
                    @disabled($disabled || ! $required)
                />
            @endif

            @if ($trigger === 'input' || $dropdown === false)
                <input
                    {{
                        $attributes->prefixed('trigger:')
                            ->withDataKey('input')
                            ->withDataKey('control')
                            ->withDataKey('group-target')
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
                                'aria-required' => $required ? 'true' : null,
                                ...TALLKit::fieldRequiredMessage($required),
                                'disabled' => $disabled ?: null,
                                'readonly' => ($multiple || $readonly) ?: null,
                            ])
                            ->classes(
                                // Direction from the text, so 1:45 PM stays in order in a right-to-left page.
                                'tallkit-field-control-base w-full [unicode-bidi:plaintext]',
                                TALLKit::fontSize(size: $size, mode: 'large'),
                                TALLKit::height(size: $size),
                                TALLKit::paddingStart(size: $size, mode: 'large'),
                                TALLKit::paddingEnd(size: $size, mode: 'large'),
                            )
                    }}
                    @if ($multiple)
                        x-bind:value="formatted() ?? ''"
                    @else
                        x-bind:inputmode="usesHour12() ? 'text' : 'numeric'"
                        @unless (TALLKit::hasContent($placeholder))
                            x-bind:placeholder="typedPlaceholder()"
                        @endunless
                        x-model="typed"
                        x-mask:dynamic="maskPattern()"
                        @focus="typing = true"
                        @keydown.enter.prevent="confirmTyped()"
                        @keydown.tab="onFieldTab($event)"
                        @blur="onFieldBlur($event)"
                    @endif
                />
            @else
                <tk:button
                    :attributes="$attributes->prefixed('trigger:')
                        ->withDataKey('control')
                        ->merge([
                            ...TALLKit::fieldInvalidAttributes($invalid),
                            ...TALLKit::fieldRequiredMessage($required),
                            // A button takes no aria-readonly: the picker reads this mark instead.
                            TALLKit::dataKey('readonly') => $readonly ?: null,
                            'x-bind:aria-labelledby' => TALLKit::hasContent($label) ? 'formatted() ? '.Js::from(TALLKit::fieldLabelId($id).' '.$id.'-value').' : '.Js::from(TALLKit::fieldLabelId($id).' '.$id.'-placeholder') : null,
                        ])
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
                    :$id
                    :aria-labelledby="TALLKit::hasContent($label) ? TALLKit::fieldLabelId($id).' '.$id.'-placeholder' : null"
                    :aria-describedby="$describedBy"
                    :$disabled
                    :$size
                >
                    <span
                        x-show="! formatted()"
                        {{
                            $attributes->prefixed('placeholder:')
                                ->merge(['id' => $id.'-placeholder'])
                                ->classes('min-w-0 flex-1 truncate text-start tallkit-placeholder-text')
                        }}
                    >{{ $placeholderText }}</span>
                    <span
                        x-show="formatted()"
                        {{
                            $attributes->prefixed('formatted:')
                                ->merge(['id' => $id.'-value'])
                                ->classes('min-w-0 flex-1 line-clamp-1 whitespace-normal text-start')
                        }}
                    >
                        {{-- Isolated, so 1:45 PM stays in order in a right-to-left page. --}}
                        <bdi x-text="formatted()"></bdi>
                    </span>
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
                        x-for="slot in rendered ? slots() : []"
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
