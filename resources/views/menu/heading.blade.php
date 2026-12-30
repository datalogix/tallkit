@aware(['size'])
@props([
    ...TALLKit::elementProps(),
    'label' => null,
    'size' => null,
])
<tk:heading
    :attributes="$attributes->withElementProps(get_defined_vars())->classes(
        'w-full justify-start',
        TALLKit::neutralText(variant: 'subtle'),
        'dark:[[popover]_&]:text-zinc-300',
        TALLKit::padding(size: $size, mode: 'smallest'),
    )"
    :size="TALLKit::shiftSize(size: $size)"
    :$label
>
    {{ $slot }}
</tk:heading>
