@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'multiple' => null,
    'range' => null,
    'trigger' => null,
    'months' => null,
    'min' => null,
    'max' => null,
    'unavailable' => null,
    'minRange' => null,
    'maxRange' => null,
    'today' => null,
    'selectableHeader' => null,
    'fixedWeeks' => null,
    'startDay' => null,
    'openTo' => null,
    'forceOpenTo' => null,
    'weekNumbers' => null,
    'locale' => null,
    'clearable' => null,
    'format' => null,
    'inputs' => null,
    'confirm' => null,
    'presets' => null,
])
@php
    $locale = TALLKit::resolveLocale($locale);
    $startDay ??= TALLKit::localeFirstDayOfWeek($locale);

    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $value = TALLKit::fieldOldValue($fieldName, $value);

    $value = TALLKit::fieldDateValue($value);
    $min = TALLKit::fieldDateValue($min);
    $max = TALLKit::fieldDateValue($max);
    $unavailable = TALLKit::fieldDateValue($unavailable);
    $openTo = TALLKit::fieldDateValue($openTo);

    if (is_string($value) && $range) {
        [$rangeStart, $rangeEnd] = array_pad(explode('/', $value, 2), 2, null);
        $value = ['start' => $rangeStart, 'end' => $rangeEnd];
    } elseif (is_string($value) && $multiple) {
        $value = array_values(array_filter(explode(',', $value)));
    }

    $placeholderText = TALLKit::plainText($placeholder, $range || $multiple ? 'Select dates' : 'Select date');
    $disabled = $attributes->isEnabled('disabled');
    $readonly = $attributes->isEnabled('readonly');
    $required = $attributes->isEnabled('required') && ! $readonly;
    $describedBy = TALLKit::describedBy($attributes->get('aria-describedby'), TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError));
    $innerSize = TALLKit::shiftSize(size: $size);

    $initialCommittedString = match (true) {
        $range => is_array($value) && ($value['start'] ?? null)
            ? (($value['end'] ?? null) ? $value['start'].'/'.$value['end'] : $value['start'])
            : '',
        (bool) $multiple => is_array($value) ? implode(',', $value) : ($value ?? ''),
        default => is_array($value) ? '' : ($value ?? ''),
    };

    $showInputs = (bool) $inputs && ! $multiple;
    $presetLabels = \TALLKit\Livewire\DateRangePreset::pickerLabels();
    $defaultPresets = 'today yesterday thisWeek last7Days last14Days last30Days thisMonth lastMonth thisYear lastYear';
    $presetKeys = $presets && $range
        ? array_values(array_filter(explode(' ', TALLKit::stringOr($presets, $defaultPresets)), fn ($key) => isset($presetLabels[$key])))
        : [];
    $showPresets = count($presetKeys) > 0;
@endphp
<tk:field.wrapper
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())"
>
    {{-- Only the root and the panel are ignored: the trigger (icon, placeholder, classes) follows each Livewire update. --}}
    <div
        wire:ignore.self
        x-data="datePicker({{
            Js::from([
                'value' => $value,
                'multiple' => (bool) $multiple,
                'range' => (bool) $range,
                'dateRange' => $range && TALLKit::isLivewirePropertyOfType((string) ($attributes->whereStartsWith('wire:model')->first() ?: $wireModel), \TALLKit\Livewire\DateRange::class),
                'trigger' => $trigger,
                'months' => $months,
                'min' => $min,
                'max' => $max,
                'unavailable' => $unavailable,
                'minRange' => $minRange,
                'maxRange' => $maxRange,
                'today' => (bool) $today,
                'selectableHeader' => (bool) $selectableHeader,
                'fixedWeeks' => (bool) $fixedWeeks,
                'startDay' => $startDay,
                'openTo' => $openTo,
                'forceOpenTo' => (bool) $forceOpenTo,
                'weekNumbers' => (bool) $weekNumbers,
                'locale' => $locale,
                'format' => $format,
                'confirm' => (bool) $confirm,
                ...($trigger === 'input' && ! $multiple ? [
                    'patternLetters' => ['day' => __('dd'), 'month' => __('mm'), 'year' => __('yyyy')],
                    'typedMessages' => ['invalid' => __('Enter a valid date.'), 'unavailable' => __('This date is not available.')],
                ] : []),
            ])
        }})"
        {{
            $attributes->prefixed('picker:')
                ->merge(['wire:key' => $attributes->get('wire:key')])
                ->classes('flex-1')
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
            icon="mdi:calendar"
            :icon:size="$innerSize"
            icon-trailing="mdi:chevron-down"
            :icon-trailing:size="$innerSize"
        >
            <input
                type="hidden"
                wire:ignore
                {{
                    $attributes
                        ->withDataKey('date-picker')
                        ->merge([
                            'name' => $name,
                            'value' => TALLKit::unlessWireModel($initialCommittedString, $attributes, $wireModel),
                            'wire:model' => $wireModel,
                        ])
                        ->withoutFieldPrefixes([
                            'picker:', 'trigger:', 'placeholder:', 'formatted:', 'popover:', 'layout:', 'presets:', 'preset:', 'calendar:', 'inputs:',
                            'start-date:', 'divider:', 'end-date:', 'single-date:',
                            'footer:', 'clearable:', 'cancel:', 'apply:',
                        ])
                        ->except(['class', 'wire:key', 'aria-describedby'])
                }}
            />

            @if ($trigger !== 'input' || $multiple)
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

            @if ($trigger === 'input')
                <input
                    {{
                        $attributes->prefixed('trigger:')
                            ->withDataKey('input')
                            ->withDataKey('control')
                            ->withDataKey('group-target')
                            ->merge([
                                'type' => 'text',
                                'role' => 'combobox',
                                'aria-haspopup' => 'dialog',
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
                        inputmode="numeric"
                        @unless (TALLKit::hasContent($placeholder))
                            x-bind:placeholder="typedPlaceholder()"
                        @endunless
                        wire:ignore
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
                                ->classes('tallkit-placeholder-text')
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

        <tk:popover
            :attributes="$attributes->prefixed('popover:')->classes('p-0 max-h-full')"
            container:wire:ignore
            :$size
            animation="none"
            keep-open
            role="dialog"
            :aria-labelledby="TALLKit::fieldLabelId($id, $label)"
            :aria-label="TALLKit::hasContent($label) ? null : 'Calendar'"
        >
            <div {{
                $attributes->prefixed('layout:')
                    ->classes(['flex divide-x divide-zinc-100 dark:divide-white/10' => $showPresets])
            }}>
                @if ($showPresets)
                    <div {{ $attributes->prefixed('presets:')->classes('flex flex-col gap-0.5 p-1') }}>
                        @foreach ($presetKeys as $key)
                            <tk:button
                                :attributes="$attributes->prefixed('preset:')->except('type')->classes('w-full justify-start')"
                                :size="$innerSize"
                                :label="TALLKit::translated($presetLabels[$key])"
                                ::data-active="isPresetActive('{{ $key }}')"
                                ::aria-pressed="isPresetActive('{{ $key }}') ? 'true' : 'false'"
                                ::disabled="! presetAvailable('{{ $key }}')"
                                type="button"
                                variant="ghost"
                                @click="applyPreset('{{ $key }}')"
                            />
                        @endforeach
                    </div>
                @endif

                <div class="min-w-0 flex-1">
                    <tk:calendar
                        :attributes="$attributes->prefixed('calendar:')->classes(TALLKit::padding(size: $size))"
                        :$size
                        :$color
                        :$months
                        :$today
                        :$selectableHeader
                        :$weekNumbers
                        :static="false"
                        :standalone="false"
                    />

                    @if ($showInputs)
                        <div {{ $attributes->prefixed('inputs:')->classes('flex items-center gap-2 border-t border-zinc-100 p-2 dark:border-white/10') }}>
                            @if ($range)
                                <input
                                    {{
                                        $attributes->prefixed('start-date:')
                                            ->classes(
                                                '
                                                    flex-1
                                                    tallkit-field-control-base
                                                    tallkit-control-standalone
                                                ',
                                                TALLKit::fontSize(size: $size),
                                                TALLKit::height(size: $size),
                                                TALLKit::paddingInline(size: $size),
                                                TALLKit::roundedSize(size: $size),
                                                TALLKit::controlFocusRing(color: $color),
                                            )
                                            ->merge([
                                                'min' => $min,
                                                'max' => $max,
                                                'disabled' => $disabled ?: null,
                                                'aria-label' => __('Start date'),
                                            ])
                                    }}
                                    type="date"
                                    x-bind:value="value?.start ?? ''"
                                    @change="setRangeBound('start', $event.target.value)"
                                />
                                <span
                                    aria-hidden="true"
                                    {{
                                        $attributes->prefixed('divider:')
                                            ->classes(TALLKit::neutralText(variant: 'subtle'))
                                    }}
                                >&ndash;</span>
                                <input
                                    {{
                                        $attributes->prefixed('end-date:')
                                            ->classes(
                                                '
                                                    flex-1
                                                    tallkit-field-control-base
                                                    tallkit-control-standalone
                                                ',
                                                TALLKit::fontSize(size: $size),
                                                TALLKit::height(size: $size),
                                                TALLKit::paddingInline(size: $size),
                                                TALLKit::roundedSize(size: $size),
                                                TALLKit::controlFocusRing(color: $color),
                                            )
                                            ->merge([
                                                'min' => $min,
                                                'max' => $max,
                                                'disabled' => $disabled ?: null,
                                                'aria-label' => __('End date'),
                                            ])
                                    }}
                                    type="date"
                                    x-bind:value="value?.end ?? ''"
                                    @change="setRangeBound('end', $event.target.value)"
                                />
                            @else
                                <input
                                    {{
                                        $attributes->prefixed('single-date:')
                                            ->classes(
                                                '
                                                    w-full
                                                    tallkit-field-control-base
                                                    tallkit-control-standalone
                                                ',
                                                TALLKit::fontSize(size: $size),
                                                TALLKit::height(size: $size),
                                                TALLKit::paddingInline(size: $size),
                                                TALLKit::roundedSize(size: $size),
                                                TALLKit::controlFocusRing(color: $color),
                                            )
                                            ->merge([
                                                'min' => $min,
                                                'max' => $max,
                                                'disabled' => $disabled ?: null,
                                                'aria-label' => __('Date'),
                                            ])
                                    }}
                                    type="date"
                                    x-bind:value="value ?? ''"
                                    @change="setSingleValue($event.target.value)"
                                />
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            @if (TALLKit::clearableEnabled($clearable, true) || $confirm)
                <div
                    {{
                        $attributes->prefixed('footer:')
                            ->classes(
                                '
                                    p-2
                                    flex items-center justify-end gap-2
                                    border-t border-zinc-100 dark:border-white/10
                                '
                            )
                    }}
                >
                    @if (TALLKit::clearableEnabled($clearable, true))
                        <tk:clearable
                            :attributes="$attributes->prefixed('clearable:')->classes(['me-auto' => $confirm])"
                            :size="$innerSize"
                            :label="TALLKit::clearableLabel($clearable, $attributes->get('clearable:label'), 'Clear')"
                            :icon="false"
                            action="clear()"
                        />
                    @endif

                    @if ($confirm)
                        <tk:button
                            :attributes="$attributes->prefixed('cancel:')"
                            label="Cancel"
                            :size="$innerSize"
                            @click="cancel()"
                            variant="none"
                        />

                        <tk:button
                            :attributes="$attributes->prefixed('apply:')"
                            label="Apply"
                            :size="$innerSize"
                            @click="apply()"
                            variant="filled"
                            :$color
                        />
                    @endif
                </div>
            @endif
        </tk:popover>
    </div>
    {{-- Outside wire:ignore, so each Livewire update brings them. --}}
    <script
        type="application/json"
        {{ TALLKit::dataKey('options') }}
    >
        {!! Illuminate\Support\Js::encode(['min' => $min, 'max' => $max, 'unavailable' => $unavailable]) !!}
    </script>
</tk:field.wrapper>
