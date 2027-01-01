@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'variant' => null,
    'color' => null,
    'border' => null,
    'rounded' => null,
    'solid' => null,
    'closable' => null,
    'label' => null,
    'dot' => null,
    'pulse' => null,
    'value' => null,
])
@php
    // An enum or an object gives its own label, color and icon. Its label is data, already translated: shown as is.
    if ($value !== null) {
        $display = TALLKit::valueDisplay($value);
        $label ??= is_string($display['label']) ? TALLKit::translated($display['label']) : $display['label'];
        $color ??= $display['color'];
        $icon ??= $display['icon'];
    }

    $variant = in_array($variant, ['soft', 'solid', 'outline', 'subtle'], true) ? $variant : ($solid ? 'solid' : 'soft');
    $solid = $variant === 'solid';
    $border ??= $variant === 'outline' ? true : null;
@endphp
@if ($dot)
    <tk:element
        as="span"
        :attributes="$attributes
            ->withDataKey('badge')
            ->withDataKey('badge-dot')
            ->merge(TALLKit::hasContent($label) ? ['role' => 'img'] : ['aria-hidden' => 'true'])
            ->classes(
                'relative inline-flex shrink-0 rounded-full [print-color-adjust:exact]',
                TALLKit::sizeScaleClass(size: $size, name: 'size', values: ['2', '2', '2.5', '3', '3.5', '4', '4.5']),
                $color === 'accent' ? 'bg-[var(--color-accent)]' : TALLKit::background(color: $color) ?? 'bg-zinc-400 dark:bg-zinc-500',
                $pulse ? 'before:absolute before:inset-0 before:rounded-full before:bg-inherit before:animate-ping motion-reduce:before:animate-none' : null,
            )"
        :tooltip="$attributes->get('tooltip', $label)"
        :aria-label="$label"
    />
@else
    @php
        $closeIcon = TALLKit::stringOr($closable);
        $hasOwnClose = Str::contains($slot, TALLKit::dataKey('badge-close'));
        $closable = $closable || $hasOwnClose;

        $linkAttributes = ['href', 'route', 'parameters', 'navigate', 'external', 'action', 'type', 'exact', 'match-query', 'current', 'target', 'rel', 'download', 'wire:navigate', 'wire:click'];
        $isClick = fn ($key) => Str::startsWith($key, ['wire:click', 'x-on:click', '@click']) && ! Str::contains($key, ['.outside', '.away']);
        $hasClick = $attributes->filter(fn ($value, $key) => $isClick($key))->isNotEmpty();
        $split = $closable && ($hasClick || $attributes->hasAny($linkAttributes) || in_array($attributes->get('as'), ['a', 'button'], true));

        // The suffix's gray sinks into a tinted badge (4.07:1 on sky): it takes the badge's own text color.
        $attributes = $attributes->withElementProps(get_defined_vars())->except('suffix:class')
            ->merge(['suffix:class' => TALLKit::classes('text-current', $attributes->get('suffix:class'))]);

        // Only a badge that renders its own close button needs its name.
        $closeName = $closable && ! $hasOwnClose ? TALLKit::plainText($label, $slot) : '';
        $closeAttributes = $closable && ! $hasOwnClose
            ? $attributes->prefixed('close:')->merge($closeName !== '' ? ['aria-label' => TALLKit::translated(__('Remove :name', ['name' => $closeName]))] : [])
            : null;

        $asButton = $hasClick && ! $attributes->hasAny(['href', 'route', 'as']);

        $elementKeys = $split ? array_map(Str::kebab(...), array_keys(TALLKit::elementProps())) : [];
        $linkOwn = fn ($key) => in_array($key, $linkAttributes, true)
            || in_array($key, $elementKeys, true)
            || in_array($key, ['as', 'disabled', 'tooltip', 'aria-label', 'aria-current'], true)
            || $isClick($key)
            || Str::startsWith($key, ['tooltip:', 'icon:', 'icon-trailing:', 'icon-dot:', 'content:', 'prefix:', 'suffix:', 'kbd:', 'info:', 'badge:']);

        $pill = ($split ? $attributes->filter(fn ($value, $key) => ! $linkOwn($key)) : $attributes)
            ->whereDoesntStartWith(['close:'])
            ->except('content:class')
            ->merge(['x-data' => $closable ? 'badge' : null])
            ->when(! $split && $asButton, fn ($attrs) => $attrs->merge(['as' => 'button']))
            ->classes(
                '
                    transition
                    duration-300
                    font-medium
                    whitespace-nowrap
                    max-w-full
                    [print-color-adjust:exact]
                ',
                TALLKit::fontSize(size: $size),
                TALLKit::roundedSize(size: $rounded ? 'full' : $size),
                TALLKit::iconSize(size: $size),
                TALLKit::gap(size: $size),
                TALLKit::paddingInline(size: $size, mode: 'small'),
                TALLKit::paddingBlock(size: $size, mode: 'smallest'),
                TALLKit::borderStyle(style: $border),
            )
            ->when($split, fn ($attrs) => $attrs->classes('relative'))
            ->when($border, fn ($c) => $c->classes(match (true) {
                $solid => 'border-black/10 dark:border-white/10',
                $color === 'accent' => 'border-[var(--color-accent)]',
                $color === 'inverse' => 'border-zinc-700 dark:border-white',
                default => 'border-(--tallkit-border)',
            }))
            ->classes(match ($variant) {
                'solid' => match ($color) {
                    'accent' => 'text-[var(--color-accent-foreground)] bg-[var(--color-accent)] [&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_15%)]',
                    'inverse' => 'text-white dark:text-zinc-700 bg-zinc-700 dark:bg-white [&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-zinc-800 dark:[&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-zinc-300',
                    default => TALLKit::solidBackground(color: $color, as: 'a,button,:has(>[data-tallkit-badge-link]:hover)') ?? 'text-white bg-zinc-500 dark:bg-zinc-600 [&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-zinc-600 dark:[&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-zinc-500',
                },
                'outline', 'subtle' => TALLKit::classes(
                    match ($color) {
                        'accent' => 'text-[var(--color-accent-content)]',
                        'inverse' => 'text-zinc-800 dark:text-white',
                        default => TALLKit::text(color: $color) ?? TALLKit::text(color: 'zinc'),
                    },
                    $variant === 'outline'
                        ? '[&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-zinc-800/5 dark:[&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-white/10'
                        : 'bg-zinc-800/4 dark:bg-white/8 [&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-zinc-800/10 dark:[&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-white/15',
                ),
                default => match ($color) {
                    'accent' => '
                        text-[var(--color-accent-foreground)]
                        bg-[color-mix(in_oklab,_var(--color-accent),_transparent_20%)]
                        dark:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_40%)]
                        [&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_30%)]
                        dark:[&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_50%)]
                    ',
                    'inverse' => 'text-white dark:text-zinc-700 bg-zinc-700/90 dark:bg-white/90 [&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-zinc-500 dark:[&:is(a,button,:has(>[data-tallkit-badge-link]:hover))]:hover:bg-zinc-300',
                    default => (TALLKit::mutedText(color: $color) ?? TALLKit::mutedText(color: 'zinc'))
                        .' '.(TALLKit::mutedBackground(color: $color, as: 'a,button,:has(>[data-tallkit-badge-link]:hover)') ?? TALLKit::mutedBackground(color: 'zinc', as: 'a,button,:has(>[data-tallkit-badge-link]:hover)')),
                },
            });
    @endphp
    @if ($split)
        <tk:element
            kind="badge"
            as="span"
            :attributes="$pill"
        >
            <tk:element
                :content:class="TALLKit::classes('block min-w-0 truncate [&:has(>*)]:flex [&:has(>*)]:items-center', $attributes->get('content:class'))"
                :as="$asButton ? 'button' : null"
                :attributes="$attributes->filter(fn ($value, $key) => $linkOwn($key))
                ->except('content:class')
                ->withDataKey('badge-link')
                ->classes('min-w-0 rounded-[inherit] after:absolute after:inset-0 after:rounded-[inherit]')"
            >
                {{ $slot }}
            </tk:element>

            @if ($closable && ! $hasOwnClose)
                <x-slot:append>
                    <tk:badge.close
                        :attributes="$closeAttributes"
                        :$size
                        :icon="$closeIcon"
                    />
                </x-slot:append>
            @endif
        </tk:element>
    @else
        <tk:element
            kind="badge"
            :content:class="TALLKit::classes('block min-w-0 truncate [&:has(>*)]:flex [&:has(>*)]:items-center', $attributes->get('content:class'))"
            :attributes="$pill"
        >
            {{ $slot }}

            @if ($closable && ! $hasOwnClose)
                <x-slot:append>
                    <tk:badge.close
                        :attributes="$closeAttributes"
                        :$size
                        :icon="$closeIcon"
                    />
                </x-slot:append>
            @endif
        </tk:element>
    @endif
@endif
