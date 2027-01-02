@props([
    'type' => null,
    'color' => null,
    'variant' => null,
    'icon' => null,
    'prepend' => null,
    'title' => null,
    'message' => null,
    'append' => null,
    'actions' => null,
    'border' => null,
    'closable' => null,
    'size' => null,
    'progress' => null,
    'duration' => null,
    'pauseOnHover' => null,
])
@php
    $type = $type === 'error' ? 'danger' : $type;

    $duration ??= $progress ? true : null;
    $duration = $duration === true || $duration === 'true' ? true : TALLKit::toMilliseconds($duration);

    $progress = $duration === true || $duration > 0 ? $progress : null;

    $palette = TALLKit::isColor($color) ? $color : match ($type) {
        'danger' => 'red',
        'success' => 'green',
        'warning' => 'yellow',
        'info' => 'blue',
        default => 'zinc',
    };

    $variant = in_array($variant, ['outline', 'subtle', 'solid'], true) ? $variant : 'soft';
    $border ??= $variant === 'outline' ? true : null;
@endphp
<tk:content
    x-data="alertComponent({{
        Js::from([
            'duration' => $duration,
            'pauseOnHover' => $pauseOnHover ?? true,
        ])
    }})"
    aria-atomic="true"
    :role="in_array($type, ['danger', 'warning']) ? 'alert' : 'status'"
    :aria-live="in_array($type, ['danger', 'warning']) ? 'assertive' : 'polite'"
    :attributes="TALLKit::attributesMerge(
            $attributes->withDataKey('alert')->whereDoesntStartWith(['message:', 'close:', 'progress:'])->except('icon:class'),
            $attributes->prefixed('message:', keepPrefix: 'description:'),
        )
        ->classes(
            'relative overflow-hidden transition-all duration-300 ease-out opacity-100',
            TALLKit::padding(size: $size),
            match ($variant) {
                'outline' => 'bg-transparent '.TALLKit::neutralText(),
                'subtle' => TALLKit::neutralBackground('faint').' '.TALLKit::neutralText(),
                // tallkit-frame: the plain buttons and texts inside take the light text too.
                'solid' => 'tallkit-frame '.TALLKit::solidBackground(color: $palette),
                default => $palette === 'inverse'
                    ? TALLKit::inverseSurface()
                    : TALLKit::mutedBackground(color: $palette).' '.TALLKit::mutedText(color: $palette),
            },
            match ($border) {
                'top' => 'border-t-3',
                'left' => 'border-l-3',
                'right' => 'border-r-3',
                'bottom' => 'border-b-3',
                true => 'border',
                default => 'border-none',
            },
            match ($border) {
                'top', 'left', 'right', 'bottom' => '',
                default => TALLKit::roundedSize(size: $size, mode: 'small'),
            },
            TALLKit::hasContent($title) ? 'items-start' : 'items-center',
        )
        ->when(
            $border,
            fn ($c) => $c->classes(match ($variant) {
                'soft' => $palette === 'inverse' ? 'border-black/20 dark:border-white/25' : 'border-(--tallkit-border)',
                'solid' => 'border-black/20 dark:border-white/25',
                default => TALLKit::border(color: $palette),
            })
        )
    "
    :$size
    :icon="is_string($icon) || $icon === false ? $icon : match ($type) {
        'danger' => 'mdi:close-circle-outline',
        'success' => 'mdi:check-circle-outline',
        'warning' => 'mdi:warning-outline',
        default => 'mdi:info-circle-outline',
    }"
    :icon:class="TALLKit::classes(
        'shrink-0',
        in_array($variant, ['soft', 'solid'], true) ? null : TALLKit::text(color: $palette),
        $attributes->get('icon:class'),
    )"
    :$title
    title:scale="large"
    title:variant="none"
    :description="$message"
    description:variant="none"
    :$append
>
    {{ $slot }}

    @if (TALLKit::hasContent($prepend) || $progress)
        <x-slot:prepend>
            {{ $prepend }}

            @if ($progress)
                <tk:progress
                    :attributes="$attributes->prefixed('progress:')
                        ->withDataKey('alert-progress')
                        ->except('bar:class')
                    "
                    :bar:class="TALLKit::classes(
                        match (true) {
                            ! in_array($progress, ['top', 'bottom'], true) => 'bg-black/5 dark:bg-white/10',
                            in_array($variant, ['soft', 'solid'], true) => 'bg-current/40',
                            default => TALLKit::background(color: $palette),
                        },
                        $attributes->get('progress:bar:class'),
                    )"
                    :overlay="in_array($progress, ['top', 'bottom'], true) ? $progress : 'fill'"
                    variable="progressValue"
                />
            @endif
        </x-slot:prepend>
    @endif

    @if (TALLKit::hasContent($actions) || $closable)
        <x-slot:actions>
            {{ $actions }}

            @if ($closable)
                <tk:alert.close
                    :attributes="$attributes->prefixed('close:')
                        ->classes(match (true) {
                            $variant === 'soft' && $palette !== 'inverse' => null,
                            in_array($variant, ['soft', 'solid'], true) => 'text-current hover:bg-current/15 focus-visible:ring-current',
                            default => 'text-current '.TALLKit::neutralBackground('faint', 'hover:'),
                        })
                    "
                    :icon="TALLKit::stringOr($closable)"
                    :$size
                />
            @endif
        </x-slot:actions>
    @endif
</tk:content>
