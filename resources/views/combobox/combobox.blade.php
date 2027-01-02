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
    $placeholderText = TALLKit::plainText($placeholder, '---');
    $isInputTrigger = $trigger === 'input';
    $disabled = $attributes->isEnabled('disabled');
    $readonly = $attributes->isEnabled('readonly');
    $required = $attributes->isEnabled('required') && ! $readonly;
    // The accessible name and description belong on the role="combobox" element, not the hidden input.
    $ariaKeys = ['aria-label', 'aria-labelledby', 'aria-describedby'];
    $ariaAttributes = [
        ...$attributes->only('aria-label')->translateAriaLabel()->getAttributes(),
        'aria-labelledby' => $attributes->get('aria-labelledby') ?? ($isInputTrigger || $attributes->has('aria-label') ? null : TALLKit::fieldLabelId($id, $label)),
        'aria-describedby' => TALLKit::describedBy($attributes->get('aria-describedby'), TALLKit::fieldDescribedBy(id: $id, description: $description, help: $help, invalid: $invalid, showError: $showError)),
    ];
@endphp
{{-- The button-like combobox is a div, which a <label for> can't target: a span, whose click it takes (see label.js). --}}
<tk:field.wrapper
    :$name
    :attributes="$attributes->withFieldProps(get_defined_vars())->merge($isInputTrigger ? [] : ['label:as' => 'span'])"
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
                    'nullable' => ! $multiple && TALLKit::isLivewirePropertyNullable((string) ($attributes->whereStartsWith('wire:model')->first() ?: $wireModel)),
                    'texts' => TALLKit::resultCountMessages(),
                ])
            }})"
            {{ $attributes->only('wire:key')->classes('flex-1') }}
        >
            @if ($isInputTrigger)
                <div
                    {{
                        $attributes->prefixed('trigger:')
                            ->withDataKey('control')
                            ->withDataKey('group-target')
                            ->merge([
                                'disabled' => $disabled ?: null,
                                'aria-disabled' => $disabled ? 'true' : null,
                            ])
                            ->except('class')
                            ->merge(['x-bind:disabled' => 'disabled', 'x-bind:aria-disabled' => "disabled ? 'true' : null"])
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
                                TALLKit::sizeScaleClass(size: $size, name: 'min-h', values: ['8', '9', '10', '12', '14', '16', '18']),
                                $attributes->pull('combobox:class'),
                                'aria-disabled:pointer-events-none',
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
                                ->withDataKey('combobox-field')
                                ->merge([
                                    'name' => $multiple ? null : $name,
                                    'value' => TALLKit::unlessWireModel(is_array($value) ? implode(',', $value) : $value, $attributes, $wireModel),
                                    'wire:model' => $wireModel,
                                    'x-bind:disabled' => 'disabled',
                                ])
                                ->withoutFieldPrefixes([
                                    'trigger:', 'search:', 'selected:', 'selected-label:', 'selected-clear:', 'selected-option:', 'toggle:',
                                    'popover:', 'listbox:', 'heading:', 'option:',
                                ])
                                ->except(['class', 'wire:key', ...$ariaKeys])
                        }}
                    />

                    @if ($listName && ! TALLKit::isRenderingLivewire())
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
                                close:x-bind:disabled="disabled"
                                close:tooltip="Remove"
                                close:x-bind:aria-label="{{ TALLKit::jsTranslate('Remove :name', ['name' => 'optionLabel(chosen)']) }}"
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
                                ->withDataKey('input')
                                ->merge([
                                    'id' => $id,
                                    ...$ariaAttributes,
                                    ...TALLKit::fieldInvalidAttributes($invalid),
                                    'aria-readonly' => $readonly ? 'true' : null,
                                    'aria-required' => $required ? 'true' : null,
                                    ...TALLKit::fieldRequiredMessage($required),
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
                            :size="TALLKit::shiftSize(size: $size)"
                            :$disabled
                            x-bind:disabled="disabled"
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
                        x-bind:disabled="disabled"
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
                    :tabindex="disabled ? -1 : 0"
                    :aria-disabled="disabled ? 'true' : null"
                    role="combobox"
                    aria-haspopup="listbox"
                    :aria-expanded="opened ? 'true' : 'false'"
                    aria-controls="{{ $id.'-listbox' }}"
                    {{
                        $attributes->prefixed('trigger:')
                            ->withDataKey('combobox')
                            ->withDataKey('control')
                            ->withDataKey('group-target')
                            ->merge([
                                'id' => $id,
                                ...$ariaAttributes,
                                ...TALLKit::fieldInvalidAttributes($invalid),
                                'aria-readonly' => $readonly ? 'true' : null,
                                'aria-required' => $required ? 'true' : null,
                                ...TALLKit::fieldRequiredMessage($required),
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
                                TALLKit::sizeScaleClass(size: $size, name: 'min-h', values: ['8', '9', '10', '12', '14', '16', '18']),
                                $attributes->pull('combobox:class'),
                                'aria-disabled:pointer-events-none',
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
                                ->withDataKey('combobox-field')
                                ->merge([
                                    'name' => $multiple ? null : $name,
                                    'value' => TALLKit::unlessWireModel(is_array($value) ? implode(',', $value) : $value, $attributes, $wireModel),
                                    'wire:model' => $wireModel,
                                    'x-bind:disabled' => 'disabled',
                                ])
                                ->withoutFieldPrefixes([
                                    'trigger:', 'search:', 'selected:', 'selected-label:', 'selected-clear:', 'selected-option:', 'toggle:',
                                    'popover:', 'listbox:', 'heading:', 'option:',
                                ])
                                ->except(['class', 'wire:key', ...$ariaKeys])
                        }}
                    />

                    <input
                        type="text"
                        tabindex="-1"
                        aria-hidden="true"
                        autocomplete="off"
                        class="sr-only"
                        {{ TALLKit::dataKey('required-proxy') }}
                        @disabled($disabled || ! $required)
                    />

                    @if ($listName && ! TALLKit::isRenderingLivewire())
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
                            {{ $attributes->prefixed('selected-label:')->classes('truncate tallkit-placeholder-text') }}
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
                                    close:x-bind:disabled="disabled"
                                    close:tooltip="Remove"
                                    close:tabindex="-1"
                                    close:x-bind:aria-label="{{ TALLKit::jsTranslate('Remove :name', ['name' => 'optionLabel(chosen)']) }}"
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
                                :class="{ 'tallkit-placeholder-text': ! selectedLabel() }"
                            ></span>

                            <tk:button
                                :attributes="$attributes->prefixed('selected-clear:')->classes('shrink-0')"
                                tooltip="Clear"
                                :size="TALLKit::shiftSize(size: $size)"
                                :$disabled
                                x-bind:disabled="disabled"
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
                    search:id="{{ $id.'-search' }}"
                    search:x-bind:aria-expanded="opened ? 'true' : 'false'"
                    items:class="focus-visible:ring-0!"
                    items:id="{{ $id.'-listbox' }}"
                    :items:aria-labelledby="TALLKit::fieldLabelId($id, $label)"
                >
                    {{ $slot }}

                    @if ($isInputTrigger)
                        <x-slot:search></x-slot:search>
                    @elseif (isset($search))
                        <x-slot:search>{{ $search }}</x-slot:search>
                    @endif

                    @php
                        $optionTemplate = null;
                    @endphp

                    @if ($options !== [])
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

                            $key = TALLKit::elementId(prefix: 'combobox-option', name: $id.'-'.$value);
                            $livewire = TALLKit::isRenderingLivewire();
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

                    @foreach ($options as $optionItemValue => $optionItemLabel)
                        @if (is_array($optionItemLabel))
                            @php
                                $optionGroupId = TALLKit::elementId(prefix: 'combobox-group', name: $id.'-'.$optionItemValue);
                            @endphp
                            {{-- A group whose options the search hid all goes away with them. --}}
                            <li
                                role="presentation"
                                class="[&:not(:has([role=option]:not([hidden])))]:hidden {{ TALLKit::spaceBlock(size: $size, mode: 'smallest') }}"
                            >
                                <tk:heading
                                    :attributes="$attributes->prefixed('heading:')->classes('px-1')"
                                    :id="$optionGroupId"
                                    :label="$optionItemValue ?: '---'"
                                    :size="TALLKit::shiftSize(size: $size)"
                                />
                                <ul
                                    role="group"
                                    aria-labelledby="{{ $optionGroupId }}"
                                    class="{{ TALLKit::spaceBlock(size: $size, mode: 'smallest') }}"
                                >
                                    @foreach ($optionItemLabel as $optionItemGroupValue => $optionItemGroupLabel)
                                        @if (($stampedOption = $stampOption($optionItemGroupValue, $optionItemGroupLabel)) !== null)
                                            {!! $stampedOption !!}
                                        @else
                                            <tk:combobox.option
                                                :attributes="$attributes->prefixed('option:')
                                                    ->wireKey(TALLKit::elementId(prefix: 'combobox-option', name: $id.'-'.$optionItemGroupValue))
                                                "
                                                :value="$optionItemGroupValue"
                                                :label="$optionItemGroupLabel"
                                            />
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                        @elseif (($stampedOption = $stampOption($optionItemValue, $optionItemLabel)) !== null)
                            {!! $stampedOption !!}
                        @else
                            <tk:combobox.option
                                :attributes="$attributes->prefixed('option:')
                                    ->wireKey(TALLKit::elementId(prefix: 'combobox-option', name: $id.'-'.$optionItemValue))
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
                                ->withDataKey('combobox-create')
                                ->classes(
                                    'flex w-full items-center gap-2 border-t border-zinc-200 text-start hover:bg-zinc-100 data-active:bg-zinc-100 dark:border-white/10 dark:hover:bg-white/10 dark:data-active:bg-white/10',
                                    TALLKit::padding(size: $size, mode: 'small'),
                                    TALLKit::fontSize(size: $size),
                                )
                        }}
                    >
                        <tk:icon
                            icon="mdi:plus"
                            :size="TALLKit::shiftSize(size: $size)"
                        />
                        <span x-text="{{ TALLKit::jsTranslate('Create ":value"', ['value' => 'creatableQuery()']) }}"></span>
                    </button>
                @endif
            </tk:popover>
        </div>
    </tk:field.control>
</tk:field.wrapper>
