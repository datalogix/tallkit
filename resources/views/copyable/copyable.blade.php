@props([
    ...TALLKit::elementProps(),
    'target' => null,
    'content' => null,
])
<tk:button
    :touch="false"
    x-cloak
    x-data="copyable({{
        Js::from([
            'failedText' => __('Copy failed'),
        ])
    }})"
    :attributes="$attributes->withElementProps(get_defined_vars())
        ->dataKey('copyable-content', $content)
        ->dataKey('copyable-target', $target)
        ->classes('min-w-6 min-h-6')
    "
    :x-bind:aria-label="TALLKit::hasContent($ariaLabel, $label, $slot)
        ? null
        : 'copied ? '.Js::from(__('Copied')).' : '.Js::from(__('Copy'))"
    variant="none"
    tooltip="Copied"
    :aria-label="TALLKit::hasContent($ariaLabel, $label, $slot) ? $ariaLabel : 'Copy'"
    tooltip:open="manual"
    icon="mdi:clipboard-multiple"
    icon:class="hidden"
    icon::class="{ 'hidden': copied }"
    iconTrailing="mdi:clipboard-check-multiple"
    icon-trailing:class="hidden"
    icon-trailing::class="{ 'hidden': !copied }"
>
    {{ $slot }}
</tk:button>
