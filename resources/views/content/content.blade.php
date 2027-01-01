@props([
    'size' => null,
    'icon' => null,
    'prepend' => null,
    'title' => null,
    'description' => null,
    'append' => null,
    'actions' => null,
    'as' => null,
])
@php
    // Inside a button or a link only phrasing content is valid: as="span" keeps every wrapper a span.
    $tag = $as === 'span' ? 'span' : 'div';
    $hasContent = TALLKit::rendersSlot($slot);
    $hasIcon = TALLKit::hasContent($icon);
    $hasPrepend = TALLKit::hasContent($prepend);
    $hasTitle = TALLKit::hasContent($title);
    $hasDescription = TALLKit::hasContent($description);
    $hasAppend = TALLKit::hasContent($append);
    $hasActions = TALLKit::hasContent($actions);
    $descriptionIsString = TALLKit::stringOr($description) !== null;
@endphp
@if ($hasIcon || $hasPrepend || $hasTitle || $hasDescription || $hasAppend || $hasActions || $hasContent)
    <{{ $tag }}
        {{
            $attributes
                ->whereDoesntStartWith(['container:', 'icon:', 'title:', 'description:', 'list:', 'actions:'])
                ->classes(
                    'flex-1 flex',
                    collect([$hasPrepend, $hasTitle, $hasDescription, $hasAppend, $hasContent])->filter()->count() > 1 ? 'items-start' : 'items-center',
                    TALLKit::fontSize(size: $size),
                    TALLKit::gap(size: $size),
                )
        }}
    >
        @if ($hasIcon && TALLKit::isSlot(slot: $icon))
            @php($iconAttrs = $attributes->prefixed('icon:'))
            <{{ $tag }}
                {{
                    $iconAttrs->classes('shrink-0')->when(
                        ! $iconAttrs->has('aria-label') && ! $iconAttrs->has('aria-labelledby'),
                        fn ($attrs) => $attrs->merge(['aria-hidden' => 'true'])
                    )
                }}
            >
                {{ $icon }}
            </{{ $tag }}>
        @elseif ($hasIcon)
            <tk:icon
                :attributes="$attributes->prefixed('icon:')"
                :$icon
                :$size
            />
        @endif

        <{{ $tag }}
            {{
                $attributes->prefixed('container:')
                    ->classes(
                        'flex-1',
                        TALLKit::spaceBlock(size: $size)
                    )
            }}
        >
            {{ $prepend }}

            <tk:heading
                :attributes="$attributes->prefixed('title:')->merge($as === 'span' ? ['as' => 'span'] : [])"
                :label="$title"
                :$size
            />

            @php($descriptionIsContent = $description !== null && ! is_string($description) && ! is_array($description) && TALLKit::hasContent($description))
            @if ($descriptionIsString || $descriptionIsContent)
                <tk:text
                    :attributes="$attributes->prefixed('description:')->merge($as === 'span' ? ['as' => 'span'] : [])"
                    :label="$descriptionIsString ? $description : null"
                    :$size
                >
                    @if ($descriptionIsContent)
                        {{ $description }}
                    @endif
                </tk:text>
            @endif

            @if ($hasContent)
                <tk:text
                    :attributes="$attributes->prefixed('description:')->when($descriptionIsString || $descriptionIsContent, fn ($attrs) => $attrs->except('id'))->merge($as === 'span' ? ['as' => 'span'] : [])"
                    :$size
                >
                    {{ $slot }}
                </tk:text>
            @endif

            @if (is_array($description))
                <tk:list
                    :attributes="$attributes->prefixed('list:')"
                    :items="$description"
                    :$size
                />
            @endif

            {{ $append }}
        </{{ $tag }}>

        @if ($hasActions)
            <{{ $tag }}
                {{
                    $attributes->prefixed('actions:')->classes(
                        'shrink-0 flex items-center',
                        TALLKit::gap(size: $size)
                    )
                }}
            >
                {{ $actions }}
            </{{ $tag }}>
        @endif
    </{{ $tag }}>
@endif
