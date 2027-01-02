@aware(['size'])
@props([
    'size' => null,
    'key' => null,
    'heading' => null,
    'subheading' => null,
    'count' => null,
    'badge' => null,
    'actions' => null,
    'footer' => null,
    'empty' => null,
])
@php
    $hasEmpty = $empty === true || TALLKit::hasContent($empty);
@endphp
<section {{
    $attributes->whereDoesntStartWith(['header:', 'cards:', 'footer:', 'badge:', 'empty:'])
        ->withDataKey('kanban-column')
        ->classes(
            'flex w-72 shrink-0 flex-col bg-zinc-100 dark:bg-white/5',
            // Its gray takes zinc-500 text under 4.5:1.
            '[--tallkit-subtle:var(--color-zinc-600)] [--tallkit-subtle-dark:var(--color-zinc-300)]',
            TALLKit::roundedSize(size: $size, mode: 'large'),
            TALLKit::padding(size: $size, mode: 'small'),
            TALLKit::gap(size: $size),
        )
}}>
    @if (TALLKit::hasContent($heading, $subheading, $actions) || $count !== null)
        <header {{ $attributes->prefixed('header:')->classes('flex items-start', TALLKit::gap(size: $size), TALLKit::paddingInline(size: $size, mode: 'smallest')) }}>
            <div class="min-w-0 flex-1">
                <div class="flex items-center {{ TALLKit::gap(size: $size, mode: 'small') }}">
                    <tk:heading
                        :label="$heading"
                        :size="TALLKit::shiftSize(size: $size)"
                        level="3"
                    />
                    @if ($count !== null)
                        <tk:badge
                            :size="TALLKit::shiftSize(size: $size, move: -2)"
                            rounded
                            :label="(string) $count"
                        />
                    @endif
                    @if (TALLKit::hasContent($badge))
                        <tk:badge
                            :attributes="$attributes->prefixed('badge:')"
                            :size="TALLKit::shiftSize(size: $size, move: -2)"
                            :label="$badge"
                        />
                    @endif
                </div>
                <tk:text
                    :label="$subheading"
                    :size="TALLKit::shiftSize(size: $size)"
                    variant="subtle"
                />
            </div>

            @if (TALLKit::hasContent($actions))
                <div class="flex shrink-0 items-center">{{ $actions }}</div>
            @endif
        </header>
    @endif

    @if ($hasEmpty)
        {{-- The empty state lies under the list of cards, in one grid cell: the list stays the drop target, Sortable never counts the empty state in a card's position, and it hides as soon as a card is in the list, during a drag too (the copy that follows the pointer on touch, .sortable-fallback, does not count). --}}
        <div class="[&>*]:[grid-area:1/1] [&:has([data-tallkit-kanban-card]:not(.sortable-fallback))>[data-tallkit-kanban-empty]]:hidden grid">
    @endif
    <div {{
        $attributes->prefixed('cards:')
            ->withDataKey('kanban-cards')
            ->withDataKey('kanban-key', $key !== null ? (string) $key : null)
            ->merge([
                'x-sort' => 'typeof moved === \'undefined\' || moved($item, $position, '.Js::from((string) $key).')',
                // An expression, unlike x-sort:group: each board sorts within its own generated group.
                // A column without a tk:kanban around it has neither: its cards only sort within it.
                'x-sort:config' => '{ animation: '.TALLKit::sortAnimation().', ...(typeof group === \'undefined\' ? {} : { group }) }',
            ])
            ->classes('flex min-h-12 flex-col', TALLKit::gap(size: $size))
    }}>
        {{ $slot }}
    </div>
    @if ($hasEmpty)
        <tk:text
            :attributes="$attributes->prefixed('empty:')
                    ->withDataKey('kanban-empty')
                    ->classes(
                        'pointer-events-none border border-dashed border-zinc-300 text-center dark:border-zinc-600',
                        TALLKit::roundedSize(size: $size),
                        TALLKit::padding(size: $size, mode: 'small'),
                    )"
            :label="$empty === true ? 'No cards' : ($empty instanceof \Illuminate\View\ComponentSlot ? null : $empty)"
            :$size
            variant="subtle"
        >{{ $empty instanceof \Illuminate\View\ComponentSlot ? $empty : '' }}</tk:text>
        </div>
    @endif

    @if (TALLKit::hasContent($footer))
        <footer {{ $attributes->prefixed('footer:')->classes(TALLKit::paddingInline(size: $size, mode: 'smallest')) }}>
            {{ $footer }}
        </footer>
    @endif
</section>
