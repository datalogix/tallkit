@aware(['size', 'variant', 'color', 'orientation'])
@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'variant' => null,
    'color' => null,
    'name' => null,
    'selected' => null,
    'label' => null,
    'badge' => null,
])
@php
    $name ??= TALLKit::stableId('tab');

    $tabId = TALLKit::stableId('tab', $name);
    $panelId = $tabId.'-panel';

    $selectedFill = TALLKit::classes(
        '[&[data-selected]_[data-tallkit-badge]]:text-current [&[data-selected]_[data-tallkit-badge]]:bg-current/20',
        match (true) {
            $color === 'accent' => '
                [&[data-selected]]:bg-[var(--color-accent)]
                [&[data-selected]]:text-[var(--color-accent-foreground)]
            ',
            TALLKit::isColor($color) => 'tallkit-color-'.$color.' [&[data-selected]]:bg-(--tallkit-solid) [&[data-selected]]:text-(--tallkit-on-solid)',
            default => '
                [&[data-selected]]:bg-zinc-800 dark:[&[data-selected]]:bg-white
                [&[data-selected]]:text-white dark:[&[data-selected]]:text-zinc-800
            ',
        },
    );
@endphp
<tk:button
    :attributes="$attributes->withElementProps(get_defined_vars())
        ->classes(
            'shrink-0',
            TALLKit::padding(size: $size),
            match ($variant) {
                'line' => TALLKit::classes(
                    'border-transparent',
                    match (true) {
                        $color === 'accent' => '
                            [&[data-selected]]:border-[var(--color-accent)]
                            [&[data-selected]]:text-[var(--color-accent-content)]
                        ',
                        TALLKit::isColor($color) => 'tallkit-color-'.$color.' [&[data-selected]]:border-(--tallkit-fill) [&[data-selected]]:text-(--tallkit-text)',
                        default => '[&[data-selected]]:border-zinc-800 dark:[&[data-selected]]:border-white',
                    },
                ),
                'pills' => TALLKit::classes('rounded-full bg-zinc-800/10 dark:bg-white/5', $selectedFill),
                'segmented' => TALLKit::classes(
                    'rounded-md [&[data-selected]]:bg-white dark:[&[data-selected]]:bg-white/20',
                    match (true) {
                        $color === 'accent' => '[&[data-selected]]:text-[var(--color-accent-content)]',
                        // Dark mode's 400 text sinks into the translucent white of the selected tab.
                        TALLKit::isColor($color) => 'tallkit-color-'.$color.' [&[data-selected]]:text-(--tallkit-text) dark:[&[data-selected]]:text-(--tallkit-on-soft)',
                        // The muted tab text is 3.1:1 on the selected white/20 over a dark popover.
                        default => 'dark:[&[data-selected]]:text-white',
                    },
                ),
                default => TALLKit::classes('border-zinc-800/10 dark:border-white/20', $selectedFill),
            },
        )
        ->when(
            $orientation === 'vertical',
            fn ($attrs) => $attrs->classes(
                match ($variant) {
                    'line' => '-me-px border-e-2',
                    'pills' => '',
                    'segmented' => '',
                    default => 'rounded-s-lg border border-e-0',
                },
            ),
            fn ($attrs) => $attrs->classes(
                match ($variant) {
                    'line' => '-mb-px border-b-2',
                    'pills' => '',
                    'segmented' => '',
                    default => 'rounded-t-lg border border-b-0',
                },
            ),
        )
    "
    :data-selected="$selected ? '' : false"
    :wire:key="$tabId"
    :data-name="$name"
    :id="$tabId"
    ::aria-controls="panelOf({{ Js::from($panelId) }})"
    role="tab"
    ::tabindex="(isSelected({{ Js::from($name) }}) || (! tabs().some((tab) => isSelected(tab.dataset.name)) && tabs()[0] === $el)) ? 0 : -1"
    ::aria-selected="isSelected({{ Js::from($name) }})"
    ::data-selected="isSelected({{ Js::from($name) }})"
    x-on:click="select({{ Js::from($name) }})"
    :$size
    :$label
    :$badge
    variant="none"
>
    {{ $slot }}
</tk:button>
