@aware(['size'])
@props([
    'type' => 'checkbox',
    'size' => null,
    'keepOpen' => null,
    'items' => null,
    'value' => null,
    'label' => null,
])
<tk:menu.group
    :attributes="$attributes->withProps(get_defined_vars(), ['label' => null])->whereDoesntStartWith(['item:'])"
    :data-keep-open="$keepOpen"
    :$size
    wire:ignore.self
    x-data="{{
        Js::from([
            'value' => $type === 'radio' ? $value : ($value ?? []),
            'menuGroup' => true,
        ])
    }}"
    x-modelable="value"
>
    @foreach (collect($items) as $key => $item)
        <tk:menu.choice
            :$type
            :attributes="TALLKit::attributesMerge($attributes->prefixed('item:'), TALLKit::attributesFromItem(is_array($item)
                ? $item + ['value' => is_string($key) ? $key : ($item['label'] ?? null)]
                : ['label' => $item, 'value' => array_is_list(collect($items)->all()) ? $item : $key]))
            "
            :$size
        />
    @endforeach

    {{ $slot }}
</tk:menu.group>
