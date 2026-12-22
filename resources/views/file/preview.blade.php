@props([
    'name' => null,
    'url' => null,
    'bytes' => null,
    'type' => null,
    'download' => true,
    'size' => null,
])
@php
    $href = TALLKit::safeHref($url);
    $path = $href ? rawurldecode(basename((string) parse_url($href, PHP_URL_PATH))) : '';
    $name = filled($name) ? (string) $name : $path;
    $type = TALLKit::fileType(pathinfo($name, PATHINFO_EXTENSION) !== '' ? $name : $path, $type);
    // As on tk:file: true downloads under the file's own name, a string suggests the name to save it as, false hides the button.
    $download = $href && $download !== null && $download !== false ? ($download === true ? '' : (string) $download) : null;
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
    @endif
</div>
