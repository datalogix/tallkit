@aware(['charset', 'private', 'size', 'color'])
@props([
    ...TALLKit::fieldProps(),
    ...TALLKit::fieldControlProps(),
    'charset' => null,
    'private' => null,
    'size' => null,
    'color' => null,
    'first' => false,
    'total' => 1,
])
<tk:input
    :attributes="$attributes->withFieldProps(get_defined_vars(), TALLKit::fieldControlProps())->except(['input:class', 'type', 'icon', 'iconTrailing', 'showError', 'mask', 'loading', 'clearable', 'kbd', 'copyable', 'viewable'])"
    :$size
    :$color
    :input:class="TALLKit::classes(
        $attributes->get('input:class'),
        // Boxes shrink below their width on a narrow screen rather than overflow it.
        'px-0! text-center uppercase min-w-0',
        TALLKit::width(size: $size).'!',
    )"
    :type="$private ? 'password' : 'text'"
    :icon="false"
    :iconTrailing="false"
    :show-error="false"
    :mask="false"
    :loading="false"
    :clearable="false"
    :kbd="false"
    :copyable="false"
    :viewable="false"
    :maxlength="$first ? $total : 1"
    :autocomplete="$first ? 'one-time-code' : 'off'"
    data-charset="{{ $charset ?? 'numeric' }}"
    inputmode="{{ $charset === null || $charset === 'numeric' ? 'numeric' : 'text' }}"
/>
