@aware(['size', 'board'])
@props([
    'size' => null,
    'board' => null,
    'key' => null,
    'header' => null,
    'footer' => null,
    'as' => null,
])
@php
    $tag = in_array($as, ['button', 'a'], true) ? $as : 'div';
    // A button or a link holds only phrasing content.
    $part = $tag === 'div' ? 'div' : 'span';
    // Only a card with a key, in a board, moves with the keyboard: the key is what moved sends.
    $movable = $board && $key !== null && $key !== '';
    // A div card takes the focus as a named group: its name is its own text, unless it has one.
    $named = $tag !== 'div' || $attributes->hasAny(['aria-label', 'aria-labelledby']);
    $id = $movable && ! $named ? ($attributes->get('id') ?? TALLKit::stableId('kanban-card', (string) $key)) : null;
@endphp
<{{ $tag }}
    {{
        $attributes->whereDoesntStartWith(['header:', 'footer:'])
            ->withDataKey('kanban-card')
            ->merge(['x-sort:item' => $key !== null ? Js::from((string) $key) : null, 'type' => $tag === 'button' ? 'button' : null])
            ->when($movable, fn ($attrs) => $attrs->withDataKey('kanban-key', (string) $key)->merge([
                'tabindex' => $tag === 'div' ? '0' : null,
                'role' => $tag === 'div' ? 'group' : null,
                'id' => $id,
                'aria-labelledby' => $id,
                'aria-description' => __('Press Space to grab the card, the arrow keys to move it within and between columns and Space again to drop it. Alt with the arrow keys moves it at once.'),
            ]))
            ->classes(
                'cursor-grab border border-zinc-200 bg-white text-start shadow-xs active:cursor-grabbing dark:border-white/10 dark:bg-zinc-800',
                '[&:is(button,a)]:hover:border-zinc-300 focus-visible:tallkit-focus-outline dark:[&:is(button,a)]:hover:border-white/20',
                'data-[tallkit-kanban-grabbed]:-rotate-1 data-[tallkit-kanban-grabbed]:bg-zinc-50 data-[tallkit-kanban-grabbed]:shadow-lg dark:data-[tallkit-kanban-grabbed]:bg-zinc-700',
                TALLKit::roundedSize(size: $size),
                TALLKit::padding(size: $size, mode: 'small'),
                TALLKit::fontSize(size: $size),
            )
    }}
>
    @if (TALLKit::hasContent($header))
        <{{ $part }}
            {{ $attributes->prefixed('header:')->classes($part === 'span' ? 'block' : null, 'mb-2') }}
            >{{ $header }}</{{ $part }}
        >
    @endif

    {{ $slot }}

    @if (TALLKit::hasContent($footer))
        <{{ $part }}
            {{ $attributes->prefixed('footer:')->classes($part === 'span' ? 'block' : null, 'mt-2') }}
            >{{ $footer }}</{{ $part }}
        >
    @endif
</{{ $tag }}>
