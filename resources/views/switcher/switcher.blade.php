@props([
    'label' => null,
    'items' => null,
    'level' => null,
    'size' => null,
    'arrow' => null,
    'ariaLabel' => null,
    'position' => null,
    'align' => null,
])
@php
    $title = TALLKit::isSlot($label) ? trim(strip_tags((string) $label)) : TALLKit::translate((string) $label);
@endphp
<tk:dropdown
    :attributes="$attributes->whereDoesntStartWith(['heading:', 'trigger:', 'popover:', 'command:', 'search:', 'item:'])"
    :$position
    :$align
>
    <tk:heading
        :attributes="$attributes->prefixed('heading:')"
        :level="$level ?? 1"
        :$size
    >
        <tk:button
            :attributes="$attributes->prefixed('trigger:')
                ->dataKey('control')
                ->classes('[:where(&)]:min-h-11 [:where(&)]:min-w-11 [:where(&)]:h-auto [:where(&)]:-mx-2 px-2 [:where(&)]:text-[length:inherit] [:where(&)]:font-[inherit] [:where(&)]:whitespace-normal')"
            variant="ghost"
            :aria-label="TALLKit::hasContent($ariaLabel) ? $ariaLabel : __('Switch from :label', ['label' => $title])"
            :icon-trailing="$arrow ?? 'mdi:chevron-down'"
            icon-trailing:class="transition-transform"
            icon-trailing::class="{ 'rotate-180': opened }"
            ::aria-expanded="opened"
            :$label
        />
    </tk:heading>

    <tk:popover
        :attributes="$attributes->prefixed('popover:')->classes('p-0 [:where(&)]:border-0 [:where(&)]:bg-transparent [:where(&)]:shadow-none [:where(&)]:max-h-none dark:[:where(&)]:bg-transparent')"
        keep-open
    >
        <tk:command
            :attributes="$attributes->prefixed('command:', with: ['search:'])
                ->classes('[:where(&)]:w-80 [:where(&)]:max-w-full [:where(&)]:shadow-md')"
            :label="TALLKit::isSlot($label) ? $title : $label"
            :$size
            search:autofocus
            x-on:selected="close()"
        >
            {{ $slot }}

            @foreach (collect($items) as $index => $item)
                <tk:switcher.item
                    :attributes="TALLKit::attributesMerge($attributes->prefixed('item:'), TALLKit::attributesFromItem($item))"
                    wire:key="{{ TALLKit::generateId(prefix: 'switcher-item', name: (string) data_get($item, 'href', $index)) }}"
                    :$size
                />
            @endforeach
        </tk:command>
    </tk:popover>
</tk:dropdown>
