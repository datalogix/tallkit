@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'id' => null,
    'accept' => null,
    'maxSize' => null,
    'maxFiles' => null,
    'multiple' => true,
])
@php
    // The hint built from the limits is translated already: tk:text shows it as is.
    $hint = TALLKit::hasContent($label) ? $label : (($autoHint = TALLKit::uploadHintText($accept, $maxSize, $maxFiles, (bool) $multiple)) !== null ? TALLKit::translated($autoHint) : null);
@endphp
@if (TALLKit::hasContent($hint))
    <tk:text
        :attributes="$attributes->withElementProps(get_defined_vars())"
        variant="subtle"
        :id="$id ? $id . '-hint' : null"
        :size="TALLKit::adjustSize(size: $size)"
        :label="$hint"
    />
@endif
