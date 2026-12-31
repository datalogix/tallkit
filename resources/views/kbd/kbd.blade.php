@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'variant' => null,
    'shortcut' => null,
])
@php
    $shortcut = TALLKit::hasContent($shortcut) ? (string) $shortcut : (TALLKit::isShortcut($label) ? $label : null);
@endphp
@if (TALLKit::hasContent($slot) || TALLKit::hasContent($label) || $shortcut !== null)
    <tk:element
        kind="kbd"
        as="kbd"
        :attributes="$attributes->withElementProps(get_defined_vars())->except(['kind', 'as'])->classes(
            TALLKit::fontSize(size: $size, weight: true),
            'pointer-events-none rounded',
            'text-zinc-600 dark:text-zinc-300',
            match ($variant) {
                'text' => 'bg-transparent',
                default => TALLKit::classes(
                    TALLKit::paddingInline(size: TALLKit::shiftSize(size: $size), mode: 'small'),
                    TALLKit::paddingBlock(size: TALLKit::shiftSize(size: $size), mode: 'smallest'),
                    TALLKit::neutralBackground(),
                    // The background is the key cap, and forced colors drop it.
                    'forced-colors:border forced-colors:border-[CanvasText]',
                ),
            },
        )"
    >
        @if ($shortcut !== null)
            @php
                $appleKeys = TALLKit::shortcutKeys($shortcut, apple: true);
                $otherKeys = TALLKit::shortcutKeys($shortcut, apple: false);
                $guessApple = TALLKit::isApplePlatform();
            @endphp

            @if ($appleKeys === $otherKeys)
                {{ $appleKeys }}
            @else
                {{-- Both are rendered: the server guesses the platform, the script marks the real one on <html>. --}}
                <span
                    {{ TALLKit::dataKey('kbd-apple') }}
                    @class([
                        'in-[[data-tallkit-platform=other]]:hidden' => $guessApple,
                        'hidden in-[[data-tallkit-platform=apple]]:inline' => ! $guessApple,
                    ])
                    >{{ $appleKeys }}</span
                ><span
                    {{ TALLKit::dataKey('kbd-other') }}
                    @class([
                        'hidden in-[[data-tallkit-platform=other]]:inline' => $guessApple,
                        'in-[[data-tallkit-platform=apple]]:hidden' => ! $guessApple,
                    ])
                    >{{ $otherKeys }}</span>
            @endif
        @else
            {{ $slot }}
        @endif
    </tk:element>
@endif
