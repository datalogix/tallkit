@props([
    'name' => null,
    'url' => null,
    'bytes' => null,
    'type' => null,
    'download' => true,
    'maxBytes' => 102400,
    'size' => null,
])
@php
    $href = TALLKit::safeHref($url);
    $path = $href ? rawurldecode(basename((string) parse_url($href, PHP_URL_PATH))) : '';
    $name = filled($name) ? (string) $name : $path;
    $type = TALLKit::fileType(pathinfo($name, PATHINFO_EXTENSION) !== '' ? $name : $path, $type);
    $download = $href && $download !== null && $download !== false ? ($download === true ? '' : (string) $download) : null;
    $text = $href && in_array($type, ['text', 'csv', 'code'], true);
    $played = $href && in_array($type, ['video', 'audio'], true);
    $maxBytes = max(1, (int) $maxBytes);
@endphp
<div
    {{
        $attributes->whereDoesntStartWith(['image:', 'pdf:', 'video:', 'audio:', 'text:', 'truncated:', 'empty:', 'download:'])
            ->withDataKey('file-preview')
            ->withDataKey('file-type', $type)
            ->classes(
                '
                    overflow-hidden rounded-lg
                    border border-zinc-200 dark:border-white/10
                ',
            )
    }}
>
    @if ($href && $type === 'image')
        <img
            {{ $attributes->prefixed('image:')->classes('block mx-auto max-w-full h-auto max-h-[70vh] object-contain') }}
            src="{{ $href }}"
            alt="{{ $name }}"
            loading="lazy"
        />
    @elseif ($href && $type === 'pdf')
        <iframe
            {{ $attributes->prefixed('pdf:')->classes('block w-full h-[70vh] min-h-96') }}
            src="{{ $href }}"
            title="{{ $name }}"
            loading="lazy"
        ></iframe>
    @else
        @if ($text || $played)
            <div
                x-data="filePreview({{ Js::from(['url' => $href, 'text' => $text, 'maxBytes' => $maxBytes]) }})"
                wire:ignore
                wire:key="{{ TALLKit::shortHash($href.'|'.$name.'|'.$type.'|'.$maxBytes.'|'.$download) }}"
            >
                @if ($type === 'video')
                    <video
                        {{ $attributes->prefixed('video:')->classes('block w-full max-h-[70vh] bg-black') }}
                        src="{{ $href }}"
                        aria-label="{{ $name }}"
                        controls
                        preload="metadata"
                        x-show="! failed"
                        x-on:error="failed = true"
                    ></video>
                @elseif ($type === 'audio')
                    <audio
                        {{ $attributes->prefixed('audio:')->classes('block w-full p-2') }}
                        src="{{ $href }}"
                        aria-label="{{ $name }}"
                        controls
                        preload="metadata"
                        x-show="! failed"
                        x-on:error="failed = true"
                    ></audio>
                @else
                    <pre
                        {{
                            $attributes->prefixed('text:')
                                ->classes(
                                    'block max-h-[70vh] min-h-24 overflow-auto p-4 font-mono text-sm whitespace-pre outline-none focus-visible:tallkit-focus-outline',
                                    TALLKit::neutralText(),
                                )
                        }}
                        role="region"
                        aria-label="{{ $name }}"
                        tabindex="0"
                        x-show="! failed"
                        x-bind:aria-busy="text === null ? 'true' : null"
                        x-text="text"
                    ></pre>
                    <p
                        {{
                            $attributes->prefixed('truncated:')
                                ->classes(
                                    'px-4 py-2 text-xs border-t border-zinc-200 dark:border-white/10',
                                    TALLKit::neutralText(variant: 'subtle'),
                                )
                        }}
                        x-show="truncated"
                        x-cloak
                    >
                        {{ __('Showing the first :size.', ['size' => TALLKit::formatFileSize($maxBytes)]) }}
                    </p>
                @endif

                <div
                    x-show="failed"
                    x-cloak
                >

        @endif

        <tk:empty
            :attributes="$attributes->prefixed('empty:')"
            :icon="TALLKit::fileTypeIcon($type)"
            :title="TALLKit::untranslated($name)"
            :description="is_numeric($bytes) ? TALLKit::translated(__('No preview available · :size', ['size' => TALLKit::formatFileSize((int) $bytes)])) : 'No preview available'"
            :$size
        >
            @if ($download !== null)
                <x-slot:actions>
                    <tk:button
                        :attributes="$attributes->prefixed('download:')"
                        :href="$href"
                        :download="$download"
                        :navigate="false"
                        icon="mdi:download"
                        label="Download"
                        :aria-label="TALLKit::translated(__('Download :name', ['name' => $name]))"
                        :$size
                    />
                </x-slot:actions>
            @endif
        </tk:empty>

        @if ($text || $played)
</div>
</div>
@endif
@endif
</div>
