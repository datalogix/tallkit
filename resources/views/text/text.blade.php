@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'scale' => null,
    'weight' => null,
    'variant' => null,
    'color' => null,
    'clamp' => null,
])
@php
    // Written out whole, so Tailwind finds each class.
    $clampClass = $slot->hasActualContent() || TALLKit::hasContent($label) ? match ((int) $clamp) {
        1 => 'line-clamp-1',
        2 => 'line-clamp-2',
        3 => 'line-clamp-3',
        4 => 'line-clamp-4',
        5 => 'line-clamp-5',
        6 => 'line-clamp-6',
        7 => 'line-clamp-7',
        8 => 'line-clamp-8',
        9 => 'line-clamp-9',
        10 => 'line-clamp-10',
        default => null,
    } : null;

    $textAttributes = $attributes->whereDoesntStartWith(['more:', 'less:'])->withElementProps(get_defined_vars())->classes(
        TALLKit::fontSize(size: $size, mode: $scale, weight: $weight),
        TALLKit::iconSize(size: $size, mode: $scale),
        TALLKit::text(color: $color) ?? match ($variant) {
            'accent' => 'text-[var(--color-accent-content)]',
            'strong' => TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:'),
            'subtle' => TALLKit::neutralText(variant: 'subtle', prefix: '[:where(&)]:'),
            'none' => '',
            default => TALLKit::neutralText(prefix: '[:where(&)]:'),
        }
    );
@endphp
@if ($clampClass === null)
    <tk:element.wrapper
        kind="text"
        as="p"
        :attributes="$textAttributes"
    > {{ $slot }} </tk:element.wrapper>
@else
    @php
        $textId = $attributes->get('id') ?? TALLKit::stableId('text');
        $moreLabel = TALLKit::translate((string) ($attributes->get('more:label') ?? 'Show all'));
        $lessLabel = TALLKit::translate((string) ($attributes->get('less:label') ?? 'Show less'));
    @endphp
    {{-- The button shows only when the text is longer than the lines; wire:ignore.self keeps it open across Livewire updates, and a focus inside (a link in the hidden lines) opens it. --}}
    <div x-data="textClamp">
        <tk:element.wrapper
            kind="text"
            as="p"
            :attributes="$textAttributes->classes($clampClass)->merge([
                'id' => $textId,
                'x-ref' => 'text',
                'x-bind:class' => '{ '.Js::from($clampClass).': ! expanded }',
                'x-on:focusin' => 'expand',
                'wire:ignore.self' => true,
            ])"
        >
            {{ $slot }}
        </tk:element.wrapper>
        <tk:button
            :attributes="$attributes->prefixed('more:')->except('label')->classes('-ms-3 mt-1')"
            x-show="long"
            x-cloak
            x-on:click="toggle"
            x-bind:aria-expanded="expanded"
            aria-expanded="false"
            aria-controls="{{ $textId }}"
            variant="ghost"
            size="sm"
        >
            <span x-text="expanded ? {{ Js::from($lessLabel) }} : {{ Js::from($moreLabel) }}">{{ $moreLabel }}</span>
        </tk:button>
    </div>
@endif
