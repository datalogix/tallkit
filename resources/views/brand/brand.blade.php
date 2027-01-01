@props([
    ...TALLKit::elementProps(),
    'size' => null,
    'name' => null,
    'logo' => null,
    'logoDark' => null,
    'alt' => null,
    'href' => null,
])
@php
    $hasSlot = TALLKit::rendersSlot($slot);
    $logo ??= $hasSlot ? null : TALLKit::findImage('logo', extensions: ['svg', 'webp', 'png', 'jpg', 'jpeg']);
    $logoDark ??= $hasSlot ? null : TALLKit::findImage('logo-dark', extensions: ['svg', 'webp', 'png', 'jpg', 'jpeg']);
    $name = $name === true || ($name === null && ! $logo && ! $logoDark && ! $hasSlot) ? config('app.name') : $name;
    $alt ??= $name ? '' : config('app.name');
    $href ??= TALLKit::routeDetect('home');

    if ($href && ! TALLKit::hasContent($name) && (TALLKit::isSlot(slot: $logo) || (! $logo && $hasSlot))) {
        $ariaLabel ??= config('app.name');
    }
@endphp
<tk:element
    kind="brand"
    as="div"
    :$href
    :attributes="$attributes->withElementProps(get_defined_vars())->except(['kind', 'as'])->whereDoesntStartWith(['logo:', 'image:', 'image-dark:', 'name:'])
        ->classes(
            'justify-center max-w-full min-w-0',
            TALLKit::paddingBlock(size: $size),
            TALLKit::gap(size: $size)
        )
    "
>
    @if (TALLKit::isSlot(slot: $logo))
        <div
            {{
                $logo->attributes->classes(
                    '
                        flex items-center justify-center
                        overflow-hidden shrink-0
                        [:where(&)]:min-w-6
                    ',
                    TALLKit::roundedSize(size: $size, mode: 'small'),
                )
            }}
        >
            @if ($logoDark)
                <span class="block dark:hidden">{{ $logo }}</span>

                @if (TALLKit::isSlot(slot: $logoDark))
                    <span class="hidden dark:block">{{ $logoDark }}</span>
                @else
                    <img
                        src="{{ $logoDark }}"
                        {{
                            $attributes->prefixed('image-dark:')
                                ->classes('hidden dark:block h-full')
                                ->merge(['alt' => $alt])
                        }}
                    />
                @endif
            @else
                {{ $logo }}
            @endif
        </div>
    @elseif ($logo || $logoDark || $hasSlot)
        <div
            {{
                $attributes->prefixed('logo:')
                    ->classes(
                        '
                            flex items-center justify-center
                            overflow-hidden shrink-0
                        ',
                        TALLKit::height(size: $size, mode: 'large'),
                        TALLKit::roundedSize(size: $size, mode: 'small'),
                    )
            }}
        >
            @if (TALLKit::isSlot(slot: $logoDark))
                <span class="hidden dark:block">{{ $logoDark }}</span>
            @elseif ($logoDark)
                <img
                    src="{{ $logoDark }}"
                    {{
                        $attributes->prefixed('image-dark:')
                            ->classes('hidden dark:block h-full')
                            ->merge(['alt' => $alt])
                    }}
                />
            @endif

            @if ($logo)
                <img
                    src="{{ $logo }}"
                    {{
                        $attributes->prefixed('image:')
                            ->classes(['block dark:hidden' => (bool) $logoDark, 'h-full'])
                            ->merge(['alt' => $alt])
                    }}
                />
            @elseif ($logoDark)
                <span class="block dark:hidden">{{ $slot }}</span>
            @else
                {{ $slot }}
            @endif
        </div>
    @endif

    <tk:heading
        :attributes="$attributes->prefixed('name:')->classes('block truncate')"
        :$size
        :label="$name"
        as="span"
    />
</tk:element>
