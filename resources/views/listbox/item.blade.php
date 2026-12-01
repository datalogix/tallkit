@aware(['size'])
@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'label' => null,
])
<li
    {{
        $attributes->prefixed('container:')
            ->classes('w-full group/item data-hidden:hidden cursor-pointer aria-disabled:cursor-default')
            ->merge(['wire:key' => $attributes->get('wire:key')])
    }}
    {{-- Counted only without a key: get()'s default is evaluated either way and would use up a number. --}}
    id="{{ $attributes->get('wire:key') ?? TALLKit::stableId('listbox-item') }}"
    role="option"
>
    {{-- No pointer events: the list highlights the option under the mouse; a CSS hover would light a second one. --}}
    <tk:button
        :attributes="$attributes->withElementProps(get_defined_vars())->except(['type', 'wire:key'])->whereDoesntStartWith(['container:'])
            ->classes('w-full justify-start pointer-events-none [&[disabled]]:opacity-disabled')"
        variant="ghost"
        :$size
        :$label
        as="div"
        :type="false"
        content:class="flex-1 justify-start text-start"
        content:data-item-content
    >
        {{ $slot }}
    </tk:button>
</li>
