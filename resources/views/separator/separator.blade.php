@props([
    'vertical' => null,
    'label' => null,
    'align' => null,
])
@php
    $vertical = (bool) $vertical;

    $lineClasses = TALLKit::classes(
        TALLKit::neutralBackground(variant: 'strong'),
        'border-0 [print-color-adjust:exact]',
    );
@endphp
@if (TALLKit::rendersSlot($slot) || TALLKit::hasContent($label))
    <div
        role="separator"
        @if ($vertical) aria-orientation="vertical" @endif
        {{
            $attributes->withDataKey('separator')
                ->whereDoesntStartWith(['content:', 'class'])
                ->classes('flex items-center', $vertical ? 'flex-col self-stretch' : 'w-full')
        }}
    >
        @if ($align !== 'start')
            <div {{ $attributes->only('class')->classes($lineClasses, $vertical ? 'w-px' : 'h-px', 'grow') }}></div>
        @endif

        <tk:element
            as="span"
            :$label
            :attributes="$attributes->prefixed('content:')->classes(
                'shrink whitespace-nowrap',
                match ($align) {
                    'start' => $vertical ? 'mb-2' : 'me-6',
                    'end' => $vertical ? 'mt-2' : 'ms-6',
                    default => $vertical ? 'my-2' : 'mx-6',
                },
                TALLKit::neutralText(variant: 'subtle'),
                TALLKit::fontSize(weight: true),
            )"
        >
            {{ $slot }}
        </tk:element>

        @if ($align !== 'end')
            <div {{ $attributes->only('class')->classes($lineClasses, $vertical ? 'w-px' : 'h-px', 'grow') }}></div>
        @endif
    </div>
@else
    <div
        role="separator"
        @if ($vertical) aria-orientation="vertical" @endif
        {{ $attributes->withDataKey('separator')->whereDoesntStartWith(['content:'])->classes($lineClasses, $vertical ? 'self-center w-px h-full' : 'h-px w-full', 'shrink-0') }}
    ></div>
@endif
