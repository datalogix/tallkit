@props([
    'country' => null,
    'src' => null,
    'size' => null,
    'circle' => null,
    'alt' => null,
])
@php
    $country = is_string($country) ? strtolower(trim($country)) : null;
    $country = $country !== null && preg_match('/^[a-z]{2}$/', $country) ? $country : null;
    $label = TALLKit::hasContent($alt) ? TALLKit::toText($alt) : null;
    // Plain classes, not [:where(&)]: they beat the square size tk:icon gives every icon.
    $height = match ($size) {
        'xs' => 'h-3',
        'sm' => 'h-3.5',
        'lg' => 'h-5',
        'xl' => 'h-6',
        '2xl' => 'h-7',
        '3xl' => 'h-8',
        default => 'h-4',
    };
@endphp
@if (TALLKit::hasContent($src))
    <img {{
        $attributes->dataKey('flag')
            ->merge(['src' => $src, 'alt' => $label ?? ''])
            ->classes('inline-block w-auto object-cover', $height, $circle ? 'aspect-square rounded-full' : 'rounded-xs')
    }} />
@elseif ($country)
    <tk:icon
        :attributes="$attributes->dataKey('flag')
            ->merge($label ? ['aria-label' => TALLKit::translated($label)] : [])
            ->classes($height, $circle ? 'aspect-square w-auto rounded-full' : 'aspect-4/3 w-auto rounded-xs')"
        :icon="$circle ? 'circle-flags:'.$country : 'flag:'.$country.'-4x3'"
    />
@endif
