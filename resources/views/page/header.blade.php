@props([
    'size' => null,
    'title' => null,
    'subtitle' => null,
    'breadcrumbs' => null,
    'actions' => null,
])
@php
    $breadcrumbItems = collect($breadcrumbs)
        ->map(fn ($item, $key) => is_string($key) && ! is_array($item) ? ['label' => $key, 'href' => $item] : $item)
        ->values();
@endphp
<header {{
    $attributes
        ->dataKey('page-header')
        ->whereDoesntStartWith(['breadcrumb:', 'container:', 'heading:', 'title:', 'subtitle:', 'actions:'])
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
                        ->wireKey(TALLKit::generateId(prefix: 'page-header-breadcrumb', name: (string) data_get($item, 'label', $index)))"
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
        <div {{ $attributes->prefixed('heading:')->classes('min-w-0 flex-1', TALLKit::spaceBlock(size: $size)) }}>
            <tk:heading
                :attributes="$attributes->prefixed('title:')"
                level="1"
                :label="$title"
                :size="TALLKit::adjustSize(size: $size, move: 1)"
            />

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

            {{ $slot }}
        </div>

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
