@aware(['size', 'square'])
@props([
    'size' => null,
    'square' => null,
    'logo' => null,
    'alt' => null,
    'src' => null,
    'initials' => null,
    'icon' => null,
    'tooltip' => null,
    'color' => null,
    'variant' => null,
    'ttl' => null,
    'status' => null,
])
@php
    [$user, $name, $email, $username] = TALLKit::userContext(attributes: $attributes);
    $singleInitials = $attributes->pull('initials:single');
    $colorSeed = $attributes->pull('color:seed');
    $initials = match (true) {
        TALLKit::hasContent($initials) => trim((string) $initials),
        TALLKit::hasContent($slot) => null,
        default => TALLKit::avatarInitials(value: $name ?? $email ?? $username, singleInitials: $singleInitials),
    };
    $src ??= data_get($user, 'image') ?: TALLKit::avatarUrl(value: $email ?? $username, ttl: $ttl);

    // The looks were color values before variant: filled is now subtle, and the old muted subtle a muted ghost.
    $muted = $color === 'subtle' && $variant === null;

    if (in_array($color, ['filled', 'outline', 'ghost', 'subtle'], true)) {
        $variant ??= match ($color) {
            'filled' => 'subtle',
            'subtle' => 'ghost',
            default => $color,
        };
        $color = null;
    }

    $variant = in_array($variant, ['subtle', 'outline', 'ghost'], true) ? $variant : null;

    if ($color === 'auto') {
        $colors = TALLKit::colors();
        $colorSeed ??= $name ?? $icon ?? $initials;
        $hash = crc32((string) $colorSeed);
        $color = $colors[$hash % count($colors)];
    }

    // The name, email and username are data: tk:element must not look them up as translation keys.
    if ($tooltip === true) {
        $tooltip = TALLKit::untranslated($name) ?? false;
    }

    $avatarName = $alt ?? TALLKit::untranslated($name) ?? TALLKit::stringOr($tooltip) ?? TALLKit::untranslated($email) ?? TALLKit::untranslated($username);

    $hasStatus = in_array($status, ['online', 'away', 'busy', 'offline'], true) || TALLKit::isColor($status);
    $statusLabel = $hasStatus ? $attributes->plainText('status:label', match ($status) {
        'online' => __('Online'),
        'away' => __('Away'),
        'busy' => __('Busy'),
        'offline' => __('Offline'),
        default => null,
    }) : '';

    // The status is part of what the avatar says: "Ana Souza, Away".
    if ($statusLabel !== '' && TALLKit::hasContent($avatarName) && $alt !== '') {
        $avatarName = TALLKit::translated(TALLKit::plainText($avatarName).', '.$statusLabel);
    }
@endphp
<tk:element
    kind="avatar"
    :$tooltip
    :attributes="$attributes->withProps(get_defined_vars(), ['ariaLabel' => null, 'iconDot' => null, 'iconTrailing' => null])
        ->whereDoesntStartWith(['image:', 'initials:', 'icon:', 'status:'])
        ->merge($alt === '' ? ['aria-hidden' => 'true'] : ($avatarName ? ['role' => $attributes->hasAny(['href', 'route', 'action', 'type']) || in_array($attributes->get('as'), ['a', 'button'], true) ? null : 'img', 'aria-label' => $avatarName instanceof \Illuminate\Contracts\Support\Htmlable ? $avatarName : (string) $avatarName] : []))
        ->classes(
            '
                justify-center
                relative flex-none isolate
                after:absolute after:inset-0 after:inset-ring-[1px] after:inset-ring-black/5 dark:after:inset-ring-white/5
                [:where(&)]:bg-zinc-200 dark:[:where(&)]:bg-zinc-800
            ',
            TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:'),
            TALLKit::fontSize(size: $size, weight: true),
            TALLKit::roundedSize(size: $square ? $size : 'full', after: true),
            TALLKit::widthHeight(size: $size, mode: 'large'),
            match ($variant) {
                'subtle' => TALLKit::neutralBackground(variant: 'faint'),
                'outline' => 'bg-transparent after:inset-ring-zinc-300 dark:after:inset-ring-zinc-600',
                'ghost' => $muted ? 'bg-transparent text-zinc-500' : 'bg-transparent',
                default => match ($color) {
                    'accent' => 'bg-[var(--color-accent)] text-[var(--color-accent-foreground)]',
                    'inverse' => 'text-white bg-zinc-800 dark:text-zinc-800 dark:bg-white',
                    default => TALLKit::pastelBackground(color: $color) ?? '',
                },
            },
            $variant ? TALLKit::text(color: $color) : null,
        )
    "
>
    @if ($src)
        <img {{
            $attributes->prefixed('image:')
                ->classes(
                    $logo
                    // Whole on white, inset to the square inscribed in a circle so its corners are not cut.
                    ? ['size-full object-contain bg-white border border-zinc-200 dark:border-zinc-700', $square ? 'p-0.5' : 'p-[15%]']
                    : 'size-full object-cover',
                    TALLKit::roundedSize(size: $square ? $size : 'full'),
                )
                ->merge([
                    'src' => $src,
                    'loading' => 'lazy',
                    'alt' => $avatarName ? '' : (string) $alt,
                    'x-data' => '',
                    // Loaded before Alpine runs, its error event already fired: decode() rejects for a broken image.
                    'x-init' => "const fail = () => { \$el.nextElementSibling?.removeAttribute('hidden'); \$el.remove() }; \$el.complete ? \$el.decode().catch(fail) : \$el.addEventListener('error', fail, { once: true })",
                ])
        }} />
    @endif
    @if ((TALLKit::hasContent($initials) || TALLKit::rendersSlot($slot)) && ! $icon)
        <span {{ $attributes->prefixed('initials:')->classes('select-none truncate m-px')->merge(['hidden' => (bool) $src]) }}>
            {{ TALLKit::hasContent($initials) ? $initials : $slot }}
        </span>
    @else
        <tk:icon
            :attributes="$attributes->prefixed('icon:')->classes('shrink-0 opacity-75')"
            :hidden="(bool) $src"
            :icon="TALLKit::stringOr($icon, 'mdi:user')"
            :$size
        />
    @endif
    @if ($hasStatus)
        <span
            {{
                $attributes->prefixed('status:')
                    ->except('label')
                    ->withDataKey('avatar-status')
                    ->classes(
                        'absolute z-1 rounded-full ring-2 ring-white dark:ring-zinc-900',
                        match ($status) {
                            'online' => 'bg-green-500',
                            'away' => 'bg-amber-400',
                            'busy' => 'bg-red-500',
                            'offline' => 'bg-zinc-400 dark:bg-zinc-500',
                            default => 'tallkit-color-'.$status.' bg-(--tallkit-fill)',
                        },
                        TALLKit::sizeScaleClass(size: $size, name: 'size', values: ['2', '2', '2.5', '3', '3.5', '4', '5']),
                        $square ? '-bottom-0.5 -end-0.5' : 'bottom-0 end-0',
                        // In a group the next avatar covers the end corner.
                        '[[data-tallkit-avatar-group]>*>&]:start-0 [[data-tallkit-avatar-group]>*>&]:end-auto',
                    )
                    ->merge(TALLKit::hasContent($avatarName) || $alt === '' || $statusLabel === '' ? ['aria-hidden' => 'true'] : ['role' => 'img', 'aria-label' => $statusLabel])
            }}
        ></span>
    @endif
</tk:element>
