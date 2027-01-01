@props([
    ...TALLKit::elementProps(),
    'as' => null,
    'label' => null,
    'labelPrepend' => null,
    'labelAppend' => null,
    'for' => null,
    'size' => null,
    'srOnly' => null,
])
@php
    $hasPrepend = TALLKit::hasContent($labelPrepend);
    $hasAppend = TALLKit::hasContent($labelAppend);
    $hasPrependOrAppend = $hasPrepend || $hasAppend;
    $tag = $as ?? ($for ? 'label' : 'span');
@endphp
@if (TALLKit::rendersSlot($slot) || TALLKit::hasContent($label) || TALLKit::rendersSlot($label))
    @if ($hasPrependOrAppend)
        <div {{
            $attributes->prefixed('area:')
                ->withDataKey('label')
                ->classes(
                    'flex items-center gap-4',
                    TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:'),
                    TALLKit::fontSize(size: $size, weight: true),
                    ['sr-only' => $srOnly],
                )
        }}>
    @endif

    @if ($hasPrepend)
        <div {{ $attributes->prefixed('label-prepend:')->classes('me-auto') }}>{{ $labelPrepend }}</div>
    @endif

    <{{ $tag }}
        x-data="label"
        {{
            $attributes->prefixed('container:')
                ->merge([
                    'id' => TALLKit::fieldLabelId($for),
                    'for' => $for && $tag === 'label' ? $for : null,
                ])
                ->withDataKey($hasPrependOrAppend ? null : 'label')
                ->classes([
                    'cursor-default inline-flex',
                    'flex-1' => $hasPrependOrAppend,
                    'sr-only' => $srOnly && ! $hasPrependOrAppend,
                ])
        }}
    >
        <tk:element
            :$label
            :icon:size="TALLKit::shiftSize(size: $size)"
            :icon-trailing:size="TALLKit::shiftSize(size: $size)"
            :badge:size="TALLKit::shiftSize(size: $size)"
            :attributes="TALLKit::attributesMerge(
                    $attributes->withElementProps(get_defined_vars())->whereDoesntStartWith(['area:', 'label-prepend:', 'label-append:', 'container:', 'info:']),
                    $attributes->prefixed('info:', keepPrefix: 'icon-trailing:'),
                )
                ->classes(
                    TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:'),
                    TALLKit::fontSize(size: $size, weight: true)
                )
            "
        >
            {{ $slot }}
        </tk:element>
    </{{ $tag }}>

    @if ($hasAppend)
        <div {{ $attributes->prefixed('label-append:')->classes('ms-auto') }}>{{ $labelAppend }}</div>
    @endif

    @if ($hasPrependOrAppend)
        </div>
    @endif
@endif
