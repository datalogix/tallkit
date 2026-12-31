@props([
    'size' => null,
    'variable' => 'file',
    'types' => null,
])
@php
    $knownTypes = $types ?? TALLKit::fileIconTypes();
    $unknown = "!['".implode("', '", $knownTypes)."'].includes({$variable}.type)";
@endphp
@foreach ([...$knownTypes, 'unknown'] as $type)
    <template x-if="{{ $type === 'unknown' ? $unknown : "{$variable}.type === '{$type}'" }}">
        <tk:icon
            :attributes="TALLKit::attributesMerge($attributes->whereDoesntStartWith('file-'), $attributes->prefixed('file-'.$type.'-icon:'))"
            :size="TALLKit::shiftSize(size: $size)"
            name="{{ $type === 'unknown' ? 'ph:file' : 'ph:file-'.$type }}"
        />
    </template>
@endforeach
