@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'variant' => null,
    'shortcut' => null,
])
@php
    $shortcut = TALLKit::hasContent($shortcut) ? (string) $shortcut : (TALLKit::isShortcut($label) ? $label : null);
    // Keys read left to right in any page: in a right-to-left one, "⌘⇧K" would otherwise show as "K⌘⇧".
    $ltr = $shortcut !== null || ! preg_match('/[\x{0590}-\x{08FF}\x{FB1D}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', TALLKit::plainText($label, $slot));
@endphp
@if (TALLKit::rendersSlot($slot) || TALLKit::hasContent($label) || $shortcut !== null)
    <tk:element
        kind="kbd"
        as="kbd"
        :attributes="$attributes->withElementProps(get_defined_vars())->except(['kind', 'as'])->merge($ltr ? ['dir' => 'ltr'] : [])->classes(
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
