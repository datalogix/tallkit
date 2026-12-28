@props([
    'size' => null,
    'title' => null,
    'subtitle' => null,
    'breadcrumbs' => null,
    'actions' => null,
    'prepend' => null,
    'facts' => null,
])
@php
    $breadcrumbItems = collect($breadcrumbs)
        ->map(fn ($item, $key) => is_string($key) && ! is_array($item) ? ['label' => $key, 'href' => $item] : $item)
        ->values();
    // A title slot that holds its own heading (a tk:switcher) is the page's h1 itself: wrapping it would nest headings.
    $titleHasHeading = TALLKit::isSlot($title) && preg_match('/<h[1-6][\s>]/i', (string) $title);
    $factItems = collect($facts)->filter(fn ($item) => TALLKit::hasContent($item))->values();
    $host = request()->getHost();
@endphp
<header {{
    $attributes
        ->withDataKey('page-header')
        ->whereDoesntStartWith(['breadcrumb:', 'container:', 'main:', 'prepend:', 'heading:', 'title:', 'subtitle:', 'facts:', 'fact:', 'actions:'])
        ->classes('min-w-0', TALLKit::spaceBlock(size: $size))
}}>
    @if ($breadcrumbItems->isNotEmpty())
        <tk:breadcrumb
            :attributes="$attributes->prefixed('breadcrumb:')"
            :$size
        >
            @foreach ($breadcrumbItems as $index => $item)
                <tk:breadcrumb.item
                    :attributes="TALLKit::attributesMerge($attributes->prefixed('breadcrumb:item:'), TALLKit::attributesFromItem($item))
                        ->wireKey(TALLKit::elementId(prefix: 'page-header-breadcrumb', name: (string) data_get($item, 'label', $index)))"
                    :current="false"
                />
            @endforeach
        </tk:breadcrumb>
    @endif

    <div {{
        $attributes->prefixed('container:')->classes(
            'flex flex-col sm:flex-row sm:items-start sm:justify-between',
            TALLKit::gap(size: $size)
        )
    }}>
        @if (TALLKit::hasContent($prepend))
            <div {{ $attributes->prefixed('main:')->classes('flex min-w-0 flex-1 items-start', TALLKit::gap(size: $size)) }}>
                <div {{ $attributes->prefixed('prepend:')->classes('flex shrink-0 items-center') }}>{{ $prepend }}</div>
        @endif

        <div {{ $attributes->prefixed('heading:')->classes('min-w-0 flex-1', TALLKit::spaceBlock(size: $size)) }}>
            @if ($titleHasHeading)
                <div {{ $attributes->prefixed('title:')->classes('min-w-0 [overflow-wrap:anywhere]') }}>
                    {{ $title }}
                </div>
            @else
                <tk:heading
                    :attributes="$attributes->prefixed('title:')"
                    level="1"
                    :label="$title"
                    :size="TALLKit::shiftSize(size: $size, move: 1)"
                />
            @endif

            @if (TALLKit::hasContent($subtitle))
                <tk:text
                    :attributes="$attributes->prefixed('subtitle:')"
                    :label="is_string($subtitle) ? $subtitle : null"
                    :$size
                >
                    @if (! is_string($subtitle))
                        {{ $subtitle }}
                    @endif
                </tk:text>
            @endif

            @if ($factItems->isNotEmpty())
                <ul {{
                    $attributes->prefixed('facts:')->classes(
                        'flex min-w-0 flex-wrap items-center gap-x-4 gap-y-1'
                    )
                }}>
                    @foreach ($factItems as $index => $item)
                        @php
                            $fact = TALLKit::attributesFromItem($item);
                            $href = data_get($item, 'href');
                            $external = is_string($href) && preg_match('#^(https?:)?//#i', $href) && strcasecmp((string) parse_url($href, PHP_URL_HOST), $host) !== 0;
                        @endphp
                        <li
                            class="max-w-full min-w-0"
                            wire:key="{{ TALLKit::elementId(prefix: 'page-header-fact', name: (string) data_get($item, 'label', $index)) }}"
                        >
                            @if (is_string($href) || data_get($item, 'route'))
                                <tk:link
                                    :attributes="TALLKit::attributesMerge($attributes->prefixed('fact:'), $fact)
                                        ->merge($external && ! array_key_exists('external', $fact) ? ['external' => true] : [])"
                                    :$size
                                    variant="subtle"
                                    :underline="false"
                                />
                            @else
                                <tk:text
                                    :attributes="TALLKit::attributesMerge($attributes->prefixed('fact:'), $fact)"
                                    as="span"
                                    :$size
                                    variant="subtle"
                                />
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            {{ $slot }}
        </div>

        @if (TALLKit::hasContent($prepend))
    </div>
    @endif

    @if (TALLKit::hasContent($actions))
        <div {{
            $attributes->prefixed('actions:')->classes(
                'flex flex-wrap items-center gap-2 sm:justify-end'
            )
        }}>
            {{ $actions }}
        </div>
    @endif
    </div>
</header>
