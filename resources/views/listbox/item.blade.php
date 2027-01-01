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
    {{-- Not the key itself: two lists on a page may use the same keys, and aria-activedescendant needs a unique id.
    The combobox's placeholder key stays: it stamps its options from that one and replaces it with their ids. --}}
    id="{{
        match (true) {
            $attributes->get('wire:key') === '__tallkit_option_key__' => '__tallkit_option_key__',
            $attributes->has('wire:key') => TALLKit::stableId('listbox-item', TALLKit::shortHash((string) $attributes->get('wire:key'))),
            default => TALLKit::stableId('listbox-item'),
        }
    }}"
    role="option"
>
    {{-- No pointer events: the list highlights the option under the mouse; a CSS hover would light a second one.
    A link stays out of the tab order, the list moves through its options, but keeps its href for a middle click. --}}
    <tk:button
        :attributes="$attributes->withElementProps(get_defined_vars())->except(['type', 'wire:key'])->whereDoesntStartWith(['container:'])
            ->classes('w-full justify-start pointer-events-none [&[disabled]]:opacity-disabled')
            ->merge($attributes->hasAny(['href', 'route']) ? ['tabindex' => '-1'] : [])"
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
