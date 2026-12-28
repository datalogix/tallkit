@props([
    'name' => null,
    'url' => null,
    'bytes' => null,
    'type' => null,
    'icon' => null,
    'download' => null,
    'external' => null,
    'size' => null,
])
@php
    $href = TALLKit::safeHref($url);
    $path = $href ? rawurldecode(basename((string) parse_url($href, PHP_URL_PATH))) : '';
    $name = filled($name) ? (string) $name : $path;
    $type = TALLKit::fileType(pathinfo($name, PATHINFO_EXTENSION) !== '' ? $name : $path, $type);
    $icon ??= TALLKit::fileTypeIcon($type);
    $download = $href && $download !== null && $download !== false ? ($download === true ? '' : (string) $download) : null;
    $external = $href && $download === null && ($external || $attributes->get('target') === '_blank');
    $actionIcon = match (true) {
        $download !== null => 'mdi:download',
        $external => 'mdi:open-in-new',
        default => null,
    };
@endphp
<{{ $href ? 'a' : 'div' }}
    {{
        $attributes->whereDoesntStartWith(['icon:', 'name:', 'bytes:', 'action-icon:'])
            ->withDataKey('file')
            ->withDataKey('file-type', $type)
            ->merge($href ? ['href' => $href] : [])
            ->merge($download !== null ? ['download' => $download] : [])
            ->merge($external ? ['target' => '_blank', 'rel' => $attributes->get('rel', 'noopener noreferrer')] : [])
            ->classes(
                '
                    group/file
                    inline-flex items-center max-w-full min-h-11 align-middle rounded-lg
                    border border-zinc-200 dark:border-white/10
                    bg-white dark:bg-white/5
                ',
                TALLKit::gap(size: $size, mode: 'small'),
                TALLKit::paddingInline(size: $size, mode: 'small'),
                TALLKit::paddingBlock(size: $size, mode: 'smallest'),
                TALLKit::fontSize(size: $size),
                TALLKit::neutralText(),
                $href ? 'transition-colors hover:bg-zinc-50 dark:hover:bg-white/10 outline-none focus-visible:tallkit-focus-outline' : null,
            )
    }}
>
    @if (TALLKit::isSlot($icon))
        {{ $icon }}
    @elseif (TALLKit::hasContent($icon))
        <tk:icon
            :attributes="$attributes->prefixed('icon:')->classes('shrink-0', TALLKit::neutralText(variant: 'subtle'))"
            :$icon
            :$size
        />
    @endif

    <span
        {{ $attributes->prefixed('name:')->classes('grow min-w-0 truncate font-medium') }}
        title="{{ $name }}"
    >{{ $name }}</span>

    @if (is_numeric($bytes))
        <span {{ $attributes->prefixed('bytes:')->classes('shrink-0 tabular-nums', TALLKit::neutralText(variant: 'subtle')) }}>{{ TALLKit::formatFileSize((int) $bytes) }}</span>
    @endif

    @if ($external)
        <span class="sr-only">{{ __('(opens in a new tab)') }}</span>
    @endif

    @if ($actionIcon)
        <tk:icon
            :attributes="$attributes->prefixed('action-icon:')->classes('shrink-0', TALLKit::neutralText(variant: 'subtle'))"
            :icon="$actionIcon"
            :$size
        />
    @endif

    {{ $slot }}
</{{ $href ? 'a' : 'div' }}>
