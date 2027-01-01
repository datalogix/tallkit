@props([
    ...TALLKit::elementProps(),
    'preview' => null,
    'swatches' => null,
    'clearable' => null,
    'dropper' => null,
    'size' => null,
    'keepOpen' => null,
    'standalone' => null,
    'value' => null,
    'format' => null,
])
@php
    $swatches ??= ['#ffffff', '#000000', '#71717a', '#ef4444', '#f97316', '#eab308', '#22c55e', '#14b8a6', '#0ea5e9', '#6366f1', '#a855f7', '#ec4899', '#84cc16', '#78716c', '#18181b'];
    $style = $preview === 'underline'
        ? "{ boxShadow: shownValue() ? 'inset 0 -4px 0 0 ' + shownValue() : '' }"
        : 'swatchStyle(shownValue())';
    $fieldAttributes = $standalone !== false
        ? $attributes->filter(fn ($value, $key) => in_array($key, ['name', 'disabled', 'readonly']) || str_starts_with($key, 'wire:model') || str_starts_with($key, 'x-model'))
        : null;
    $ariaLabelBinding = TALLKit::hasContent($ariaLabel) ? Js::from(TALLKit::translate($ariaLabel))." + (shownValue() ? ', ' + shownValue() : '')" : null;
@endphp
@if ($standalone !== false)
    <div
        wire:ignore.self
        x-data="colorPicker({{
            Js::from([
                'value' => $value,
                'format' => $format,
            ])
        }})"
        {{ $attributes->only('wire:key')->classes('inline-flex') }}
    >
        <input
            type="hidden"
            {{
                $fieldAttributes
                    ->withDataKey('color-picker')
                    ->merge(['value' => TALLKit::unlessWireModel($value)])
            }}
        />
@endif

<tk:dropdown :attributes="$attributes->prefixed('dropdown:')">
    <tk:dropdown.button
        :attributes="$attributes->withElementProps(get_defined_vars())->whereDoesntStartWith(['dropdown:', 'popover:', 'swatch:', 'option:', 'footer:', 'custom:', 'dropper:', 'clearable:', 'wire:model', 'x-model'])->except(['name', 'wire:key'])->merge($ariaLabelBinding ? ['x-bind:aria-label' => $ariaLabelBinding] : [])"
        icon="mdi:palette"
        :$size
        ::style="{{ $style }}"
        :icon::class="$preview === 'underline' ? null : '{
            \'opacity-100\': !shownValue(),
            \'opacity-0\': shownValue(),
        }'"
        :arrow="false"
    />

    <tk:popover
        :attributes="$attributes->prefixed('popover:')->classes('p-2 space-y-2')"
        :$keepOpen
        role="dialog"
        aria-label="Pick color"
    >
        <div {{ $attributes->prefixed('swatch:')->classes('grid grid-cols-5 gap-1') }}>
            <template
                x-for="(swatch, index) in {{ Js::from(array_values($swatches)) }}"
                :key="index"
            >
                <tk:button
                    :attributes="$attributes->prefixed('option:')
                        ->withDataKey('color-picker-swatch')
                        ->classes(
                            '
                                tallkit-control-transition
                                inset-ring inset-ring-black/10 dark:inset-ring-white/20

                                [&[data-active]]:ring-2
                                [&[data-active]]:ring-offset-2
                                [&[data-active]]:ring-black/40
                                [&[data-active]]:dark:ring-white/60
                                [&[data-active]]:ring-offset-white
                                [&[data-active]]:dark:ring-offset-zinc-700
                            ',
                            TALLKit::widthHeight(size: $size)
                        )
                    "
                    ::data-active="isActive(swatch)"
                    ::aria-pressed="String(isActive(swatch))"
                    @click="pick(swatch)"
                    ::title="swatch"
                    ::aria-label="swatch"
                    ::style="swatchStyle(swatch)"
                />
            </template>
        </div>

        <div {{
            $attributes->prefixed('footer:')
                ->classes('flex items-center justify-between gap-2 border-t border-zinc-100 pt-2 dark:border-white/10')
        }}>
            <div class="flex items-center gap-2">
                <input
                    type="color"
                    data-keep-open
                    x-bind:value="hexValue()"
                    @input="previewNative($event.target.value)"
                    @change="pickNative($event.target.value)"
                    @blur="draft = null"
                    {{
                        $attributes->prefixed('custom:')
                            ->classes(
                                'cursor-pointer tallkit-control-surface',
                                TALLKit::roundedSize(size: $size),
                                TALLKit::widthHeight(size: $size)
                            )
                            ->merge(['title' => __('Custom color'), 'aria-label' => __('Custom color')])
                    }}
                />

                @if ($dropper)
                    <tk:button
                        :attributes="$attributes->prefixed('dropper:')"
                        tooltip="Pick color from screen"
                        variant="none"
                        :size="TALLKit::shiftSize(size: $size)"
                        @click="dropColor()"
                        x-show="hasEyeDropper()"
                        icon="heroicons:eye-dropper"
                    />
                @endif
            </div>

            @if (TALLKit::clearableEnabled($clearable, true))
                <tk:clearable
                    :attributes="$attributes->prefixed('clearable:')"
                    :size="TALLKit::shiftSize(size: $size)"
                    :label="TALLKit::clearableLabel($clearable, $attributes->get('clearable:label'), 'Clear')"
                    :icon="false"
                    action="clear()"
                    x-bind:class="{ hidden: ! value }"
                />
            @endif
        </div>
    </tk:popover>
</tk:dropdown>

@if ($standalone !== false)
    </div>
@endif
