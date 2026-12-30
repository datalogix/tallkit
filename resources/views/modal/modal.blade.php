@props([
    'size' => null,
    'name' => null,
    'shortcut' => null,
    'dismissible' => null,
    'persist' => null,
    'closable' => null,
    'position' => null,
    'variant' => null,
    'backdrop' => null,
    'trigger' => null,

    'prepend' => null,
    'title' => null,
    'subtitle' => null,
    'description' => null,
    'append' => null,
    'actions' => null,
    'separator' => null,
    'content' => null,
])
@php
    $name ??= TALLKit::stableId('modal');
    $closable ??= $variant === 'bare' ? false : true;

    $titleId = TALLKit::elementId(prefix: 'modal', name: $name, suffix: 'title');
    $subtitleId = TALLKit::elementId(prefix: 'modal', name: $name, suffix: 'subtitle');
@endphp
@isset($trigger)
    <tk:modal.trigger
        :attributes="$attributes->prefixed('trigger:')"
        :$name
    > {{ $trigger }} </tk:modal.trigger>
@endisset
<dialog
    wire:ignore.self
    x-data="modal({{
        Js::from([
            'name' => $name,
            'dismissible' => $dismissible,
            'persist' => $persist,
            'shortcut' => $shortcut,
            'open' => TALLKit::isModalFlashed($name),
        ])
    }})"
    closedby="none"
    {{
        $attributes->whereDoesntStartWith([
            'trigger:', 'close:', 'section:',
            'container:', 'title:', 'icon', 'badge', 'subtitle:', 'list:', 'actions:', 'separator:', 'content:',
        ])->classes(
            '
                outline-none
                focus-visible:outline-none

                [&:open]:opacity-100
                [&:open]:scale-100
                [&:open]:duration-150
                [&:open]:translate-x-0
                [&:open]:transition-all
                [&:open]:transition-discrete

                [&:open]:backdrop:opacity-100
                [&:open]:backdrop:scale-100
                [&:open]:backdrop:duration-150
                [&:open]:backdrop:translate-x-0
                [&:open]:backdrop:transition-all
                [&:open]:backdrop:transition-discrete

                starting:opacity-0
                starting:backdrop:opacity-0
            ',
            match ($backdrop) {
                'strong' => 'backdrop:bg-black/90',
                'subtle' => 'backdrop:bg-black/10',
                false, 'ghost' => 'backdrop:hidden',
                default => 'backdrop:bg-black/50',
            },
            match ($variant) {
                default => 'fixed m-auto overflow-auto [:where(&)]:max-w-xl [:where(&)]:min-w-[min(20rem,100%)]',
                'flyout' => match ($position) {
                    'top' => 'fixed m-0 min-w-[100vw] border-b',
                    'bottom' => 'fixed m-0 min-w-[100vw] border-t',
                    'left' => 'fixed m-0 max-h-dvh min-h-dvh border-e',
                    default => 'fixed m-0 max-h-dvh min-h-dvh border-s',
                },
                'floating' => match ($position) {
                    'top' => 'fixed m-2 min-w-[calc(100vw-1rem)]',
                    'bottom' => 'fixed m-2 min-w-[calc(100vw-1rem)]',
                    default => 'fixed m-2 max-h-[calc(100dvh-1rem)] min-h-[calc(100dvh-1rem)]',
                },
                'bare' => 'fixed m-auto',
            },
            match ($variant) {
                default => 'starting:transform-[scale(0.95)]',
                'flyout', 'floating' => match ($position) {
                    'top' => '
                        overflow-y-auto
                        mb-auto
                        [&:open]:starting:-translate-y-1/2
                    ',
                    'bottom' => '
                        overflow-y-auto
                        mt-auto
                        [&:open]:starting:translate-y-1/2
                    ',
                    'left' => '
                        md:[:where(&)]:min-w-[25rem]
                        overflow-y-auto
                        mr-auto
                        [&:open]:starting:-translate-x-1/2
                        rtl:mr-0
                        rtl:ml-auto
                        rtl:[&:open]:starting:translate-x-1/2
                    ',
                    default => '
                        md:[:where(&)]:min-w-[25rem]
                        overflow-y-auto ml-auto
                        [&:open]:starting:translate-x-1/2
                        rtl:ml-0
                        rtl:mr-auto
                        rtl:[&:open]:starting:-translate-x-1/2
                    ',
                },
            },
            match ($variant) {
                default => 'ring ring-black/5 dark:ring-zinc-700',
                'flyout' => 'border-transparent dark:border-zinc-700',
                'bare' => '',
            },
            match ($variant) {
                default => '[:where(&)]:bg-white dark:[:where(&)]:bg-zinc-800',
                'bare' => '[:where(&)]:bg-transparent',
            },
            match ($variant) {
                default => 'shadow-lg rounded-xl',
                'flyout', 'bare' => '',
            },
        )
            ->merge([
                TALLKit::dataKey(name: 'modal') => $name,
                'aria-labelledby' => TALLKit::hasContent($title) ? $titleId : null,
                'aria-describedby' => TALLKit::hasContent($subtitle) ? $subtitleId : null,
            ])
    }}
>
    <tk:section
        :attributes="$attributes->prefixed('section:', with: [
                'icon', 'badge',
                'container:', 'title:', 'subtitle:', 'list:', 'actions:', 'separator:', 'content:',
            ])
            ->classes($variant === 'bare' ? '' : 'p-6', '[:where(&)]:text-start')
        "
        :$size
        :$prepend
        :$title
        title:id="{{ $titleId }}"
        title:level="2"
        :$subtitle
        subtitle:id="{{ $subtitleId }}"
        :$description
        :$append
        :$content
        :separator="$separator ?? false"
    >
        {{ $slot }}

        <x-slot:actions>
            {{ $actions }}

            @if (isset($close))
                {{ $close }}
            @elseif ($closable !== false)
                <tk:modal.close
                    :attributes="$attributes->prefixed('close:')
                        ->classes('absolute top-0 end-0 mt-4 me-4')"
                    :size="TALLKit::shiftSize(size: $size)"
                    tooltip="Close"
                    variant="ghost"
                    icon="mdi:close"
                />
            @endif
        </x-slot:actions>
    </tk:section>
</dialog>
