@props([
    'label' => null,
    'value' => null,
    'icon' => null,
    'color' => null,
    'size' => null,
    'placeholder' => null,
    'position' => null,
    'align' => null,
])
@php
    $model = $attributes->whereStartsWith('wire:model')->first();
    $value ??= $model ? data_get(TALLKit::livewireComponent(), $model) : null;
    // A list (labels, several assignees) shows its items joined: e() takes no array.
    $value = is_array($value) || $value instanceof Illuminate\Contracts\Support\Arrayable
        ? collect($value)->flatten()->filter(fn ($item) => TALLKit::hasContent($item))->implode(', ')
        : $value;
    $filled = TALLKit::hasContent($value);
    $readonly = $attributes->isEnabled('readonly');
    $size ??= 'sm';
    $label = TALLKit::translate($label);
    $placeholder = TALLKit::hasContent($placeholder) ? TALLKit::translate($placeholder) : $label;
    $isColored = $filled && TALLKit::isColor($color);

    // The visible text is the value alone; the label before it, for screen readers only, names the property.
    $content = $filled
        ? new Illuminate\Support\HtmlString((TALLKit::hasContent($label) ? '<span class="sr-only">'.e($label).': </span>' : '').e($value))
        : $placeholder;

    $dropdownAttributes = $attributes->prefixed('dropdown:');
    $icon = $filled ? (TALLKit::hasContent($icon) ? $icon : null) : ($readonly ? null : 'mdi:plus');
    $attributes = $attributes->whereDoesntStartWith(['wire:model', 'readonly', 'dropdown:'])
        ->withDataKey('property')
        ->withDataKey('property-empty', ! $filled)
        ->when(! $filled, fn ($attrs) => $attrs->classes('[:where(&)]:text-zinc-500 dark:[:where(&)]:text-zinc-400'));
@endphp
@if ($readonly)
    <tk:element
        :$icon
        :icon:size="TALLKit::shiftSize(size: $size)"
        :attributes="$attributes->classes(
            '[:where(&)]:align-middle [:where(&)]:font-medium [:where(&)]:whitespace-nowrap',
            TALLKit::fontSize(size: $size),
            TALLKit::gap(size: $size),
            TALLKit::height(size: $size),
            TALLKit::paddingInline(size: $size, mode: 'largest'),
            $isColored ? 'tallkit-color-'.$color.' [:where(&)]:text-(--tallkit-text)' : null,
            $filled && ! $isColored ? TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:') : null,
        )"
    >{{ $content }}</tk:element>
@elseif (TALLKit::rendersSlot($slot))
    <tk:dropdown
        :$position
        :$align
        :attributes="$dropdownAttributes"
    >
        <tk:button
            variant="ghost"
            :$size
            :color="$isColored ? $color : null"
            :$icon
            :$attributes
        >{{ $content }}</tk:button>

        {{ $slot }}
    </tk:dropdown>
@else
    <tk:button
        variant="ghost"
        :$size
        :color="$isColored ? $color : null"
        :$icon
        :$attributes
    >{{ $content }}</tk:button>
@endif
