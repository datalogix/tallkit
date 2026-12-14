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
])
<section {{
    $attributes->whereDoesntStartWith(['header:', 'cards:', 'footer:', 'badge:'])
        ->dataKey('kanban-column')
        ->classes(
            'flex w-72 shrink-0 flex-col bg-zinc-100 dark:bg-white/5',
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
                        :size="TALLKit::adjustSize(size: $size)"
                        level="3"
                    />
                    @if ($count !== null)
                        <tk:badge
                            :size="TALLKit::adjustSize(size: $size, move: -2)"
                            rounded
                            :label="(string) $count"
                        />
                    @endif
                    @if (TALLKit::hasContent($badge))
                        <tk:badge
                            :attributes="$attributes->prefixed('badge:')"
                            :size="TALLKit::adjustSize(size: $size, move: -2)"
                            :label="$badge"
                        />
                    @endif
                </div>
                <tk:text
                    :label="$subheading"
                    :size="TALLKit::adjustSize(size: $size)"
                    variant="subtle"
                />
            </div>

            @if (TALLKit::hasContent($actions))
                <div class="flex shrink-0 items-center">{{ $actions }}</div>
            @endif
        </header>
    @endif

    <div {{
        $attributes->prefixed('cards:')
            ->dataKey('kanban-cards')
            ->merge([
                'x-sort' => 'typeof moved === \'undefined\' || moved($item, $position, '.Js::from((string) $key).')',
                // An expression, unlike x-sort:group: each board sorts within its own generated group.
                // A column without a tk:kanban around it has neither: its cards only sort within it.
                'x-sort:config' => 'typeof group === \'undefined\' ? {} : { group }',
            ])
            ->classes('flex min-h-12 flex-col', TALLKit::gap(size: $size))
    }}>
        {{ $slot }}
    </div>

    @if (TALLKit::hasContent($footer))
        <footer {{ $attributes->prefixed('footer:')->classes(TALLKit::paddingInline(size: $size, mode: 'smallest')) }}>
            {{ $footer }}
        </footer>
    @endif
</section>
