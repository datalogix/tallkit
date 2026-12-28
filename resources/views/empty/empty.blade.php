@props([
    'size' => null,
    'icon' => 'mdi:inbox-outline',
    'title' => null,
    'description' => null,
    'actions' => null,
    'border' => null,
])
@php
    $title = TALLKit::hasContent($title) ? $title : 'No records found';
@endphp
<div {{
    $attributes->prefixed('container:')
        ->withDataKey('empty')
        ->classes(
            'flex justify-center text-center',
            TALLKit::roundedSize(size: $size, mode: 'large'),
            TALLKit::padding(size: $size, mode: 'largest'),
            TALLKit::borderStyle(style: $border),
            $border ? 'border-zinc-300 dark:border-white/20' : null,
        )
}}>
    <tk:content
        :attributes="$attributes->withProps(get_defined_vars(), ['icon' => null, 'title' => null, 'description' => null])
            ->whereDoesntStartWith(['container:'])
            ->merge([
                ...TALLKit::isSlot(slot: $icon) ? [] : ['icon:size' => TALLKit::shiftSize(size: $size, move: 3)],
                'icon:class' => 'text-zinc-400 dark:text-zinc-500',
                'description:variant' => 'subtle',
                'title:size' => TALLKit::shiftSize(size: $size),
            ])
            ->classes('flex-col items-center [&_[data-tallkit-heading]]:mx-auto [&_[data-tallkit-heading]]:justify-center [&_[data-tallkit-heading]]:text-center')
        "
        :$size
        :$actions
    >
        {{ $slot }}
    </tk:content>
</div>
