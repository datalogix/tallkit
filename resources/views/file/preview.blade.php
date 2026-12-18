@props([
    'name' => null,
    'url' => null,
    'bytes' => null,
    'type' => null,
    'size' => null,
])
@php
    $href = TALLKit::safeHref($url);
    $path = $href ? rawurldecode(basename((string) parse_url($href, PHP_URL_PATH))) : '';
    $name = filled($name) ? (string) $name : $path;
    $type = TALLKit::fileType(pathinfo($name, PATHINFO_EXTENSION) !== '' ? $name : $path, $type);
@endphp
<div
    {{
        $attributes->whereDoesntStartWith(['image:', 'pdf:', 'empty:', 'download:'])
            ->dataKey('file-preview')
            ->dataKey('file-type', $type)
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
        <tk:empty
            :attributes="$attributes->prefixed('empty:')"
            :icon="TALLKit::fileTypeIcon($type)"
            :title="$name"
            :description="implode(' · ', array_filter([__('No preview available'), is_numeric($bytes) ? TALLKit::formatFileSize((int) $bytes) : null]))"
            :$size
        >
            @if ($href)
                <x-slot:actions>
                    <tk:button
                        :attributes="$attributes->prefixed('download:')"
                        :href="$href"
                        download=""
                        :navigate="false"
                        icon="mdi:download"
                        :aria-label="__('Download :name', ['name' => $name])"
                        :$size
                    >
                        {{ __('Download') }}
                    </tk:button>
                </x-slot:actions>
            @endif
        </tk:empty>
    @endif
</div>
