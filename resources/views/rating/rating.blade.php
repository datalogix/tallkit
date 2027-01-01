@props([
    'size' => null,
    'label' => null,
    'description' => null,
    'value' => null,
    'max' => null,
    'readonly' => null,
    'clearable' => null,
    'icon' => 'mdi:star',
    'iconHalf' => 'mdi:star-half-full',
    'iconEmpty' => 'mdi:star-outline',
    'color' => null,
])
@php
    $max = max(1, (int) ($max ?? 5));
    // Stars take the palette's 400, the bright shade, rather than the darker text one.
    $filled = TALLKit::isColor($color ?? 'yellow') ? 'tallkit-color-'.($color ?? 'yellow').' text-(--tallkit-400)' : TALLKit::text(color: $color);
    // An empty star is all that shows the scale: 3:1 against the page, as any graphic.
    $empty = 'text-zinc-500';
    $starSize = TALLKit::shiftSize(size: $size, move: 1);
@endphp
@if ($readonly)
    @php
        $rating = is_numeric($value) ? max(0, min($max, round((float) $value * 2) / 2)) : 0;
    @endphp
    <span {{
        $attributes
            ->withDataKey('rating')
            ->translateAriaLabel()
            ->merge(['role' => 'img', 'aria-label' => __(':value of :max', ['value' => $rating, 'max' => $max])])
            ->classes('inline-flex items-center')
    }}>
        @for ($star = 1; $star <= $max; $star++)
            @php
                $starIcon = match (true) {
                    $rating >= $star => $icon,
                    $rating >= $star - 0.5 => $iconHalf,
                    default => $iconEmpty,
                };
            @endphp
            <tk:icon
                :icon="$starIcon"
                :size="$starSize"
                :class="$rating >= $star - 0.5 ? $filled : $empty"
            />
        @endfor
    </span>
@else
    @php
        [$name, $fieldName, $label, , $invalid, $wireModel, $groupId] = $attributes->fieldContext(label: $label);
        // The binding goes on each radio, whole: on the fieldset it checks nothing and loses its modifiers.
        $modelAttributes = $attributes->whereStartsWith(['wire:model', 'x-model'])->getAttributes() ?: array_filter(['wire:model' => $wireModel]);
        $required = $attributes->isEnabled('required') ?: null;
        $value = TALLKit::fieldOldValue($fieldName, $value);
    @endphp
    <tk:fieldset
        :$label
        :$description
        :$size
        :attributes="$attributes->whereDoesntStartWith(['star:', 'error:', 'wire:model', 'x-model'])
            ->except('required')
            ->withDataKey('rating')
            ->merge(['x-data' => 'rating('.Js::from(['clearable' => TALLKit::clearableEnabled($clearable)]).')'])
        "
    >
        <div class="inline-flex items-center">
            @for ($star = 1; $star <= $max; $star++)
                <label {{
                    $attributes->prefixed('star:')
                        ->withDataKey('rating-star')
                        ->classes('relative cursor-pointer rounded-sm [&:has(input:focus-visible)]:tallkit-focus-outline in-disabled:cursor-default')
                }}>
                    <input
                        type="radio"
                        class="peer sr-only"
                        name="{{ $name ?? $groupId }}"
                        value="{{ $star }}"
                        aria-label="{{ __(':value of :max', ['value' => $star, 'max' => $max]) }}"
                        @checked((string) $value === (string) $star)
                        @required($required)
                        @if ($invalid) aria-invalid="true" @endif
                        {{ new \Illuminate\View\ComponentAttributeBag($modelAttributes) }}
                    />
                    <tk:icon
                        :icon="$iconEmpty"
                        :size="$starSize"
                        :class="$empty"
                    />
                    <tk:icon
                        :icon="$icon"
                        :size="$starSize"
                        :class="'absolute inset-0 [opacity:var(--tallkit-rating-fill,0)] '.$filled"
                    />
                </label>
            @endfor
        </div>

        <tk:error
            :attributes="$attributes->prefixed('error:')"
            :name="$fieldName"
        />
    </tk:fieldset>
@endif
