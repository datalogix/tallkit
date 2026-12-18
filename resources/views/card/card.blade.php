@props([
    'size' => null,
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
])
<div
    {{
        $attributes
            ->dataKey('card')
            ->whereDoesntStartWith([
                'image:', 'section:',
                'icon', 'badge', 'container:', 'list:', 'title:', 'subtitle:', 'separator:', 'content:', 'actions:',
            ])
            ->classes(
                '
                    [:where(&)]:bg-white dark:[:where(&)]:bg-zinc-800
                    border border-zinc-100 dark:border-white/10
                    overflow-hidden shadow-sm
                ',
                TALLKit::fontSize(size: $size),
                TALLKit::roundedSize(size: $size, mode: 'large'),
            )
    }}
>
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
