@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'multiple' => null,
    'searchable' => true,
    'trigger' => null,
    'creatable' => null,
])
@php
    [$name, $fieldName, $label, $placeholder, $invalid, $wireModel, $id] = $attributes->fieldContext(label: $label, id: $id, scope: get_defined_vars());
    $value = TALLKit::optionValue(TALLKit::fieldOldValue($fieldName, $value));

    if ($multiple && is_string($value)) {
        $value = array_values(array_filter(explode(',', $value), 'strlen'));
    }

    $listName = $multiple && $name ? Str::finish(Str::before($name, '[]'), '[]') : null;

    $hasControl = TALLKit::hasContent($prepend, $icon, $append, $loading, $iconTrailing, $kbd) || $attributes->has('class');
    $options = TALLKit::parseOptions(attributes: $attributes);
    $placeholderText = TALLKit::translate(TALLKit::stringValue($placeholder, '---'));
    $isInputTrigger = $trigger === 'input';
    $disabled = $attributes->isEnabled('disabled');
    $readonly = $attributes->isEnabled('readonly');
@endphp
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
                    'tallkit-control-wrapper-expanded',
                    TALLKit::roundedSize(size: $size, mode: 'large'),
                    TALLKit::controlFocusRingNested(color: $color, expanded: true),
                ),
            )
        "
    >
        <div
            wire:ignore
            x-data="combobox({{
                Js::from([
                    'value' => $value ?? ($multiple ? [] : null),
                    'multiple' => $multiple,
                    'trigger' => $trigger,
                    'creatable' => (bool) $creatable,
                    'texts' => [
                        'none' => __('No records found'),
                        'one' => __(':count result available'),
                        'other' => __(':count results available'),
                    ],
                ])
            }})"
            {{ $attributes->only('wire:key')->classes('flex-1') }}
        >
            @if ($isInputTrigger)
                <div
                    {{
                        $attributes->prefixed('trigger:')
                            ->dataKey('control')
                            ->dataKey('group-target')
                            ->touchTarget($touch)
                            ->merge([
                                'disabled' => $disabled ?: null,
                                'aria-disabled' => $disabled ? 'true' : null,
                            ])
                            ->except('class')
                            ->classes([
                                '
                                    tallkit-field-control-base
                                    flex
                                    items-center
                                    flex-wrap
                                    gap-1
                                ',
                                TALLKit::fontSize(size: $size, mode: 'large'),
                                TALLKit::paddingStart(size: $size, mode: 'large'),
                                TALLKit::paddingEnd(size: $size, mode: 'large'),
                                TALLKit::paddingBlock(size: $size, mode: 'smallest'),
                                TALLKit::generateClassBySize(size: $size, name: 'min-h', values: ['8', '9', '10', '12', '14', '16', '18']),
                                $attributes->pull('combobox:class'),
                                'pointer-events-none' => $disabled,
                            ])
                            ->when(
                                ! $hasControl,
                                fn ($attrs) => $attrs->classes(
                                    'tallkit-control-standalone-expanded',
                                    TALLKit::roundedSize(size: $size, mode: 'large'),
                                    TALLKit::controlFocusRing(color: $color, expanded: true),
                                ),
                            )
                    }}
                >
                    <input
                        type="hidden"
                        {{
                            $attributes
                                ->dataKey('combobox-field')
                                ->merge([
                                    'name' => $multiple ? null : $name,
                                    'value' => TALLKit::unlessLivewire(is_array($value) ? implode(',', $value) : $value, $attributes, $wireModel),
                                    'wire:model' => $wireModel,
                                ])
                                ->withoutFieldPrefixes([
                                    'trigger:', 'search:', 'selected:', 'selected-label:', 'selected-clear:', 'selected-option:', 'toggle:',
                                    'popover:', 'listbox:', 'heading:', 'option:',
                                ])
                                ->except(['class', 'wire:key'])
                        }}
                    />

                    @if ($listName && ! TALLKit::inLivewire())
                        <template
                            x-for="item in value"
                            :key="item"
                        >
                            <input
                                type="hidden"
                                name="{{ $listName }}"
                                :value="item"
                                @disabled($disabled)
                            />
                        </template>
                    @endif

                    @if ($multiple)
                        <template
                            x-for="chosen in selectedValues()"
                            :key="String(chosen)"
                        >
                            <tk:badge
                                :attributes="$attributes->prefixed('selected-option:')->classes('truncate')"
                                :$size
                                @before-dismiss.prevent="
                                    remove(chosen);
                                    combobox.focus();
                                "
                                closable
                                :close:disabled="$disabled"
                                close:tooltip="Remove"
                                close:x-bind:aria-label="{{ Js::from(__('Remove')) }} + ': ' + optionLabel(chosen)"
                                content:class="block truncate"
                            >
                                <span x-text="optionLabel(chosen)"></span>
                            </tk:badge>
                        </template>
                    @endif

                    <input
                        type="text"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-haspopup="listbox"
                        aria-controls="{{ $id.'-listbox' }}"
                        :aria-expanded="opened ? 'true' : 'false'"
                        autocomplete="off"
                        @if ($multiple)
                            :placeholder="selectedValues().length > 0 ? '' : {{ Js::from($placeholderText) }}"
                        @else
                            placeholder="{{ $placeholderText }}"
                        @endif
                        {{
                            $attributes->prefixed('search:')
                                ->dataKey('input')
                                ->merge([
                                    'id' => $id,
                                    'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                                    ...TALLKit::fieldInvalidAttributes($invalid),
                                    'aria-readonly' => $readonly ? 'true' : null,
                                    'disabled' => $disabled ?: null,
                                    'readonly' => $readonly ?: null,
                                ])
                                ->classes(
                                    '
                                        flex-1 min-w-0 truncate
                                        bg-transparent
                                        border-0 outline-none p-0
                                        disabled:cursor-not-allowed
                                        order-last
                                    '
                                )
                        }}
                    />

                    @unless ($multiple)
                        <tk:button
                            :attributes="$attributes->prefixed('selected-clear:')->classes('shrink-0 order-last')"
                            tooltip="Clear"
                            :size="TALLKit::adjustSize(size: $size)"
                            :$disabled
                            x-show="! opened && selectedLabel()"
                            x-cloak
                            variant="none"
                            icon="mdi:close"
                            @click.stop="
                                clearValue();
                                combobox.focus();
                            "
                        />
                    @endunless

                    <tk:button
                        :attributes="$attributes->prefixed('toggle:')->classes('shrink-0 order-last')"
                        :$disabled
                        variant="none"
                        icon="ph:caret-up-down"
                        tabindex="-1"
                        aria-hidden="true"
                        @click.stop="toggle()"
                    />
                </div>
            @else
                <div
                    tabindex="{{ $disabled ? '-1' : '0' }}"
                    role="combobox"
                    @if (TALLKit::hasContent($label)) aria-labelledby="{{ $id }}-label" @endif
                    aria-haspopup="listbox"
                    :aria-expanded="opened ? 'true' : 'false'"
                    aria-controls="{{ $id.'-listbox' }}"
                    {{
                        $attributes->prefixed('trigger:')
                            ->dataKey('combobox')
                            ->dataKey('control')
                            ->dataKey('group-target')
                            ->touchTarget($touch)
                            ->merge([
                                'id' => $id,
                                'aria-describedby' => TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError),
                                ...TALLKit::fieldInvalidAttributes($invalid),
                                'aria-readonly' => $readonly ? 'true' : null,
                                'disabled' => $disabled ?: null,
                                'aria-disabled' => $disabled ? 'true' : null,
                            ])
                            ->except('class')
                            ->classes([
                                '
                                    tallkit-field-control-base
                                    peer
                                    cursor-default

                                    truncate

                                    bg-size-[1.5em_1.5em]
                                    bg-no-repeat

                                    bg-position-[right_.5rem_center]
                                    rtl:bg-position-[left_.5rem_center]

                                    flex
                                    items-center
                                    flex-wrap
                                    gap-1
                                ',
                                TALLKit::fontSize(size: $size, mode: 'large'),
                                TALLKit::paddingStart(size: $size, mode: 'large'),
                                '[:where(&)]:pe-9',
                                TALLKit::paddingBlock(size: $size, mode: 'smallest'),
                                TALLKit::generateClassBySize(size: $size, name: 'min-h', values: ['8', '9', '10', '12', '14', '16', '18']),
                                $attributes->pull('combobox:class'),
                                'pointer-events-none' => $disabled,
                            ])
                            ->when(
                                ! $hasControl,
                                fn ($attrs) => $attrs->classes(
                                    'tallkit-control-standalone-expanded',
                                    TALLKit::roundedSize(size: $size, mode: 'large'),
                                    TALLKit::controlFocusRing(color: $color, expanded: true),
                                ),
                            )
                    }}
                >
                    <input
                        type="hidden"
                        {{
                            $attributes
                                ->dataKey('combobox-field')
                                ->merge([
                                    'name' => $multiple ? null : $name,
                                    'value' => TALLKit::unlessLivewire(is_array($value) ? implode(',', $value) : $value, $attributes, $wireModel),
                                    'wire:model' => $wireModel,
                                ])
                                ->withoutFieldPrefixes([
                                    'trigger:', 'search:', 'selected:', 'selected-label:', 'selected-clear:', 'selected-option:', 'toggle:',
                                    'popover:', 'listbox:', 'heading:', 'option:',
                                ])
                                ->except(['class', 'wire:key'])
                        }}
                    />

                    @if ($listName && ! TALLKit::inLivewire())
                        <template
                            x-for="item in value"
                            :key="item"
                        >
                            <input
                                type="hidden"
                                name="{{ $listName }}"
                                :value="item"
                                @disabled($disabled)
                            />
                        </template>
                    @endif

                    @if ($multiple)
                        <span
                            {{ $attributes->prefixed('selected-label:')->classes('truncate', TALLKit::neutralText(variant: 'muted')) }}
                            x-show="selectedValues().length === 0"
                            x-text="{{ Js::from($placeholderText) }}"
                        ></span>

                        <div
                            {{ $attributes->prefixed('selected:')->classes('truncate flex flex-wrap gap-1') }}
                            x-show="selectedValues().length > 0"
                        >
                            <template
                                x-for="chosen in selectedValues()"
                                :key="String(chosen)"
                            >
                                <tk:badge
                                    :attributes="$attributes->prefixed('selected-option:')->classes('truncate')"
                                    :$size
                                    @before-dismiss.prevent="
                                        remove(chosen);
                                        combobox.focus();
                                    "
                                    closable
                                    :close:disabled="$disabled"
                                    close:tooltip="Remove"
                                    close:tabindex="-1"
                                    close:x-bind:aria-label="{{ Js::from(__('Remove')) }} + ': ' + optionLabel(chosen)"
                                    content:class="block truncate"
                                >
                                    <span x-text="optionLabel(chosen)"></span>
                                </tk:badge>
                            </template>
                        </div>
                    @else
                        <div {{ $attributes->prefixed('selected:')->classes('truncate flex items-center gap-2') }}>
                            <span
                                {{ $attributes->prefixed('selected-label:')->classes('truncate flex-1') }}
                                x-text="selectedLabel() ?? {{ Js::from($placeholderText) }}"
                                :class="{ '{{ TALLKit::neutralText(variant: 'muted') }}': ! selectedLabel() }"
                            ></span>

                            <tk:button
                                :attributes="$attributes->prefixed('selected-clear:')->classes('shrink-0')"
                                tooltip="Clear"
                                :size="TALLKit::adjustSize(size: $size)"
                                :$disabled
                                tabindex="-1"
                                x-show="! opened && selectedLabel()"
                                x-cloak
                                variant="none"
                                icon="mdi:close"
                                @click.stop="
                                    clearValue();
                                    combobox.focus();
                                "
                            />
                        </div>
                    @endif
                </div>
            @endif

            <tk:popover
                :attributes="$attributes->prefixed('popover:')
                    ->classes(TALLKit::spaceBlock(size: $size), 'max-h-full')"
                :$size
                animation="none"
            >
                <tk:listbox
                    :attributes="$attributes->prefixed('listbox:')"
                    :$searchable
                    :$size
                    :$multiple
                    :standalone="false"
                    :search:color="$color"
                    items:class="focus-visible:ring-0!"
                    items:id="{{ $id.'-listbox' }}"
                    :items:aria-labelledby="TALLKit::hasContent($label) ? $id.'-label' : null"
                >
                    {{ $slot }}

                    @if ($isInputTrigger)
                        <x-slot:search></x-slot:search>
                    @elseif (isset($search))
                        <x-slot:search>{{ $search }}</x-slot:search>
                    @endif

                    @php
                        $optionRows = [];

                        foreach ($options as $optionItemValue => $optionItemLabel) {
                            if (is_array($optionItemLabel)) {
                                $optionRows[] = ['heading', $optionItemValue, null];

                                foreach ($optionItemLabel as $optionItemGroupValue => $optionItemGroupLabel) {
                                    $optionRows[] = ['option', $optionItemGroupValue, $optionItemGroupLabel];
                                }
                            } else {
                                $optionRows[] = ['option', $optionItemValue, $optionItemLabel];
                            }
                        }

                        $optionTemplate = null;
                    @endphp

                    @if ($optionRows !== [])
                        @php
                            ob_start();
                        @endphp
                        <tk:combobox.option
                            :attributes="$attributes->prefixed('option:')->merge(['wire:key' => '__tallkit_option_key__'])"
                            value="__tallkit_option_value__"
                            label="__tallkit_option_label__"
                        />
                        @php
                            $optionTemplate = ob_get_clean();
                        @endphp
                    @endif

                    @php
                        $stampOption = function ($value, $label) use ($optionTemplate, $id) {
                            // Numbers as text: they take the fast path.
                            if (is_int($label) || is_float($label)) {
                                $label = (string) $label;
                            }

                            if ($optionTemplate === null || ! is_string($label) || $label === '' || ! (is_string($value) || is_int($value))) {
                                return null;
                            }

                            $key = TALLKit::generateId(prefix: 'combobox-option', name: $id.'-'.$value);
                            $livewire = TALLKit::inLivewire();
                            $text = e(TALLKit::translate($label));

                            return strtr($optionTemplate, [
                                'id="__tallkit_option_key__"' => 'id="'.($livewire ? $key : TALLKit::stableId('listbox-item')).'"',
                                ' wire:key="__tallkit_option_key__"' => $livewire ? ' wire:key="'.$key.'"' : '',
                                '="__tallkit_option_value__"' => '="'.trim(e((string) $value)).'"',
                                '="__tallkit_option_label__"' => '="'.trim($text).'"',
                                '__tallkit_option_label__' => str_contains($text, "\n") ? nl2br($text) : $text,
                            ]);
                        };
                    @endphp

                    @foreach ($optionRows as [$optionRowType, $optionItemValue, $optionItemLabel])
                        @if ($optionRowType === 'heading')
                            <tk:heading
                                :attributes="$attributes->prefixed('heading:')->classes('px-1')"
                                :label="$optionItemValue ?: '---'"
                                :size="TALLKit::adjustSize(size: $size)"
                            />
                        @elseif (($stampedOption = $stampOption($optionItemValue, $optionItemLabel)) !== null)
                            {!! $stampedOption !!}
                        @else
                            <tk:combobox.option
                                :attributes="$attributes->prefixed('option:')
                                    ->wireKey(TALLKit::generateId(prefix: 'combobox-option', name: $id.'-'.$optionItemValue))
                                "
                                :value="$optionItemValue"
                                :label="$optionItemLabel"
                            />
                        @endif
                    @endforeach
                </tk:listbox>

                @if ($creatable)
                    <button
                        type="button"
                        tabindex="-1"
                        role="option"
                        aria-selected="false"
                        id="{{ $id }}-create"
                        x-show="creatableQuery()"
                        x-on:mousedown.prevent
                        x-on:click="create()"
                        {{
                            $attributes->prefixed('create:')
                                ->dataKey('combobox-create')
                                ->classes(
                                    'flex w-full items-center gap-2 border-t border-zinc-200 text-start hover:bg-zinc-100 data-active:bg-zinc-100 dark:border-white/10 dark:hover:bg-white/10 dark:data-active:bg-white/10',
                                    TALLKit::padding(size: $size, mode: 'small'),
                                    TALLKit::fontSize(size: $size),
                                )
                        }}
                    >
                        <tk:icon
                            icon="mdi:plus"
                            :size="TALLKit::adjustSize(size: $size)"
                        />
                        <span x-text="{{ Js::from(__('Create ":value"')) }}.replace(':value', creatableQuery())"></span>
                    </button>
                @endif
            </tk:popover>
        </div>
    </tk:field.control>
</tk:field.wrapper>
