@props([
    'size' => null,
    'variant' => null,
    'color' => null,
    'scheme' => null,
    'image' => null,
    'alt' => null,
    'header' => null,
    'footer' => null,
    'prepend' => null,
    'title' => null,
    'subtitle' => null,
    'description' => null,
    'append' => null,
    'actions' => null,
    'separator' => null,
    'divided' => null,
    'content' => null,
    'flush' => null,
    'href' => null,
    'route' => null,
    'parameters' => null,
    'navigate' => null,
    'external' => null,
])
@php
    $linked = TALLKit::hasContent($href) || TALLKit::hasContent($route);
    $linkLabel = $linked ? TALLKit::plainText($attributes->plainText('aria-label'), $title, $subtitle) : '';
    $newTab = $attributes->get('target') === '_blank' || in_array($external, [true, '_blank'], true);
@endphp
<div
    {{
        $attributes
            ->withDataKey('card')
            ->whereDoesntStartWith([
                'image:', 'section:', 'link:',
                'icon', 'badge', 'container:', 'list:', 'title:', 'subtitle:', 'separator:', 'content:', 'actions:',
            ])
            ->when($linked, fn ($attrs) => $attrs->except(['aria-label', 'target', 'rel'])->classes('
        relative
        has-[>[data-tallkit-card-link]:focus-visible]:tallkit-focus-outline
        '))
            ->classes(
                TALLKit::cardClasses(color: $color, variant: $variant, scheme: $scheme),
                'overflow-hidden',
                TALLKit::fontSize(size: $size),
                TALLKit::roundedSize(size: $size, mode: 'large'),
            )
    }}
>
    {{--
        A stretched link under the content, not an <a> around it: the buttons and links inside stay
        interactive (layout.css lets their clicks through) and the card's name is its title.
    --}}
    @if ($linked)
        <tk:element
            kind="card-link"
            :attributes="$attributes->prefixed('link:')
                ->merge(array_filter([
                    'target' => $attributes->get('target'),
                    'rel' => $attributes->get('rel') ?? ($newTab ? 'noopener noreferrer' : null),
                ]), escape: false)
                ->classes('absolute inset-0 rounded-[inherit] focus-visible:outline-none hover:bg-current/5 transition-colors')
            "
            :$href
            :$route
            :$parameters
            :$navigate
            :$external
            :aria-label="$linkLabel === '' ? null : TALLKit::translated($linkLabel)"
        />
    @endif
    @if ($image)
        <img
            {{ $attributes->prefixed('image:')->classes('w-full object-cover') }}
            src="{{ $image }}"
            alt="{{ $alt === null ? '' : TALLKit::translate($alt) }}"
        />
    @endif

    {{ $header }}

    <tk:section
        :attributes="
            $attributes->prefixed('section:',
                with: ['icon', 'badge', 'container:', 'list:', 'title:', 'subtitle:', 'separator:', 'content:', 'actions:']
            )->when($flush, fn ($attrs) => $attrs->except(['header:class', 'content:class'])->merge([
                'header:class' => trim('px-(--tallkit-card-padding) pt-(--tallkit-card-padding) '.$attrs->get('header:class')),
                'content:class' => trim('rounded-b-[inherit] first:rounded-t-[inherit] '.$attrs->get('content:class')),
                'content:'.TALLKit::dataKey('card-flush') => true,
            ], escape: false))->classes(
                $flush
                    ? [
                        'first:rounded-t-[inherit] last:rounded-b-[inherit]',
                        match ($size) {
                            'xs' => '[--tallkit-card-padding:calc(var(--spacing)*3)]',
                            'sm' => '[--tallkit-card-padding:calc(var(--spacing)*3.5)]',
                            'lg' => '[--tallkit-card-padding:calc(var(--spacing)*5)]',
                            'xl' => '[--tallkit-card-padding:calc(var(--spacing)*6)]',
                            '2xl' => '[--tallkit-card-padding:calc(var(--spacing)*7)]',
                            '3xl' => '[--tallkit-card-padding:calc(var(--spacing)*8)]',
                            default => '[--tallkit-card-padding:calc(var(--spacing)*4)]',
                        },
                    ]
                    : TALLKit::padding(size: $size, mode: 'largest')
            )
        "
        :$size
        :$prepend
        :$title
        :$subtitle
        :$description
        :$append
        :$actions
        :$separator
        :$divided
        :$content
    >
        {{ $slot }}
    </tk:section>

    {{ $footer }}
</div>
