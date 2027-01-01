@props([
    'src' => null,
    'alt' => null,
    'ratio' => null,
    'fit' => 'cover',
    'rounded' => null,
    'caption' => null,
    'fallback' => null,
    'icon' => null,
    'initials' => null,
    'size' => null,
])
@php
    $imageAttributes = ['srcset', 'sizes', 'width', 'height', 'loading', 'decoding', 'fetchpriority', 'crossorigin', 'referrerpolicy', 'usemap', 'ismap'];
    $ratio = match (true) {
        $ratio === 'square' => '1 / 1',
        $ratio === 'video' => '16 / 9',
        is_string($ratio) && preg_match('/^\s*(\d+(?:\.\d+)?)\s*[\/:]\s*(\d+(?:\.\d+)?)\s*$/', $ratio, $parts) === 1 => $parts[1].' / '.$parts[2],
        is_numeric($ratio) && $ratio > 0 => (string) $ratio,
        default => null,
    };
    // Sized as the <img> would be from its width and height, so the space is kept while it loads and when it fails.
    $width = $attributes->get('width');
    $height = $attributes->get('height');
    $intrinsic = ! $ratio && is_numeric($width) && is_numeric($height) && $width > 0 && $height > 0;
    $fit = in_array($fit, ['cover', 'contain', 'fill', 'none', 'scale-down'], true) ? $fit : 'cover';
    $rounded = match (true) {
        $rounded === true => TALLKit::roundedSize(size: $size, mode: 'large'),
        in_array($rounded, ['none', 'full'], true) => TALLKit::roundedSize(size: $rounded),
        is_string($rounded) && $rounded !== '' => TALLKit::roundedSize(size: $rounded, mode: 'large'),
        default => null,
    };
    $fallbackSrc = is_string($fallback) && $fallback !== '' ? $fallback : null;
    $altText = $alt === null ? null : TALLKit::plainText($alt);
    $hasCaption = TALLKit::hasContent($caption);
    $root = $attributes->whereDoesntStartWith(['image:', 'fallback:', 'icon:', 'caption:', 'frame:'])->except($imageAttributes);
    $frame = $hasCaption ? $attributes->prefixed('frame:') : $root;
    $frame = $frame
        ->withDataKey('image')
        ->classes(
            'relative overflow-hidden',
            $ratio ? 'block w-full' : 'inline-block max-w-full align-middle',
            $rounded,
        )
        ->when($ratio, fn ($bag) => $bag->style('aspect-ratio: '.$ratio))
        ->when($intrinsic, fn ($bag) => $bag->style('aspect-ratio: '.(float) $width.' / '.(float) $height.'; width: '.(float) $width.'px'))
        ->merge(TALLKit::hasContent($src) ? ['x-data' => 'imageFallback'.($fallbackSrc ? '('.Js::from(['fallback' => $fallbackSrc]).')' : '')] : []);
@endphp
@if ($hasCaption)
    <figure {{ $root->classes('max-w-full') }}>
@endif
<span {{ $frame }}>
    @if (TALLKit::hasContent($src))
        <img
            {{
                $attributes->only($imageAttributes)
                    ->merge(['loading' => 'lazy', 'decoding' => 'async'])
                    ->merge($attributes->prefixed('image:')->getAttributes())
                    ->classes(
                        'block',
                        $ratio || $intrinsic ? 'size-full' : 'max-w-full h-auto',
                        'object-'.$fit,
                    )
                    ->merge(array_filter(['src' => $src, 'alt' => $altText], fn ($value) => $value !== null))
            }}
            x-ref="image"
            x-bind:hidden="failed"
        />
    @endif
    <span
        {{
            $attributes->prefixed('fallback:')
                ->withDataKey('image-fallback')
                ->classes(
                    'flex items-center justify-center select-none',
                    $ratio || $intrinsic ? 'absolute inset-0' : 'min-h-24 min-w-24',
                    TALLKit::neutralBackground(variant: 'faint'),
                    // zinc-500 is 4.38:1 on this gray.
                    'text-zinc-600 dark:text-zinc-400',
                    TALLKit::fontSize(size: $size, weight: true),
                )
                ->merge(TALLKit::hasContent($altText) ? ['role' => 'img', 'aria-label' => $altText] : ['aria-hidden' => 'true'])
        }}
        @if (TALLKit::hasContent($src))
            hidden
            x-bind:hidden="! failed"
        @endif
    >
        @if (TALLKit::isSlot($fallback) && TALLKit::hasContent($fallback))
            {{ $fallback }}
        @elseif (TALLKit::hasContent($initials))
            {{ trim((string) $initials) }}
        @else
            <tk:icon
                :attributes="$attributes->prefixed('icon:')->classes('shrink-0')"
                :icon="TALLKit::stringOr($icon, 'mdi:image-off-outline')"
                :size="TALLKit::shiftSize(size: $size, move: 2)"
            />
        @endif
    </span>
</span>
@if ($hasCaption)
    <figcaption {{
        $attributes->prefixed('caption:')
            ->classes(
                'mt-2',
                TALLKit::neutralText(variant: 'subtle'),
                TALLKit::fontSize(size: TALLKit::shiftSize(size: $size)),
            )
    }}>
        {{ TALLKit::isSlot($caption) ? $caption : TALLKit::translate($caption) }}
    </figcaption>
    </figure>
@endif
