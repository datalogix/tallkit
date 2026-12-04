@props([
    'source' => null,
    'code' => null,
    'language' => 'html',
    'title' => null,
    'copyable' => true,
    'maxLines' => null,
    'rtl' => true,
    'center' => false,
])
@php
    // `source` is filled in at compile time with the Blade written inside the tag (PreviewSourceCompiler).
    $code ??= $source !== null ? base64_decode($source) : null;
@endphp
<div
    {{
        $attributes
            ->dataKey('preview')
            ->whereDoesntStartWith(['canvas:', 'code:', 'rtl:'])
            ->classes('
        [:where(&)]:overflow-hidden rounded-xl
        [:where(&)]:ring-1 [:where(&)]:ring-zinc-950/10 dark:[:where(&)]:ring-white/10
        ')
    }}
>
    {{--
        No x-data around the slot: Alpine writes the undeclared state of a component to the outermost x-data.
        wire:ignore.self keeps the dir set by the right-to-left button through a Livewire update; the slot still updates.
    --}}
    <div
        wire:ignore.self
        {{
            $attributes->prefixed('canvas:')
                ->dataKey('preview-canvas')
                ->merge(['data-toc-skip' => true])
                ->classes(
                    '
                        relative min-h-32 p-6 sm:p-10
                        [:where(&)]:bg-white dark:[:where(&)]:bg-zinc-900
                    ',
                    $center ? 'flex items-center justify-center' : '[:where(&)]:flex [:where(&)]:flex-wrap [:where(&)]:items-center gap-3',
                )
        }}
    >
        {{ $slot }}
    </div>

    @if (TALLKit::hasContent($code))
        <tk:code
            :attributes="$attributes->prefixed('code:')->classes('rounded-none ring-0 border-t border-zinc-950/10 dark:border-white/10')"
            :$code
            :$language
            :$title
            :$copyable
            :$maxLines
        >
            @if ($rtl)
                <x-slot:actions>
                    <span
                        x-data="{ rtl: false }"
                        class="contents"
                    >
                        <tk:button
                            :attributes="$attributes->prefixed('rtl:')"
                            size="xs"
                            variant="ghost"
                            icon="mdi:format-textdirection-r-to-l"
                            :aria-label="__('Preview right to left')"
                            :tooltip="__('Preview right to left')"
                            x-on:click="rtl = ! rtl; $el.closest({{ Js::from(TALLKit::dataSelector('preview')) }}).querySelector({{ Js::from(TALLKit::dataSelector('preview-canvas')) }}).dir = rtl ? 'rtl' : ''"
                            x-bind:aria-pressed="rtl"
                            x-bind:class="rtl && 'text-(--color-accent-content)!'"
                        />
                    </span>
                </x-slot:actions>
            @endif
        </tk:code>
    @endif
</div>
