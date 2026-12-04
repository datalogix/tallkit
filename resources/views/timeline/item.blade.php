@aware(['size'])
@props([
    'size' => null,
    'title' => null,
    'description' => null,
    'time' => null,
    'icon' => null,
    'color' => null,
])
<li {{
    $attributes
        ->dataKey('timeline-item')
        ->whereDoesntStartWith(['marker:', 'title:', 'description:', 'time:'])
        ->classes('group/timeline-item flex', TALLKit::gap(size: $size, mode: 'large'))
}}>
    <div
        class="flex shrink-0 flex-col items-center {{ TALLKit::generateClassBySize(size: $size, name: 'w', values: ['5', '6', '7', '8', '9', '10', '12']) }}"
        aria-hidden="true"
    >
        @if (TALLKit::hasContent($icon))
            <span {{
                $attributes->prefixed('marker:')
                    ->classes(
                        'flex shrink-0 items-center justify-center rounded-full',
                        TALLKit::generateClassBySize(size: $size, name: 'size', values: ['5', '6', '7', '8', '9', '10', '12']),
                        TALLKit::pastelBackground(color: $color) ?? 'bg-zinc-100 text-zinc-600 dark:bg-white/10 dark:text-white/80',
                    )
            }}>
                @if (TALLKit::isSlot(slot: $icon))
                    {{ $icon }}
                @else
                    <tk:icon
                        :$icon
                        :size="TALLKit::adjustSize(size: $size, move: -1)"
                    />
                @endif
            </span>
        @else
            <span
                {{
                    $attributes->prefixed('marker:')
                        ->classes(
                            'mt-1.5 size-2.5 shrink-0 rounded-full',
                            TALLKit::background(color: $color) ?? 'bg-zinc-400 dark:bg-white/40',
                        )
                }}
            ></span>
        @endif

        <span class="mt-1 w-px flex-1 bg-zinc-200 group-last/timeline-item:hidden dark:bg-white/10"></span>
    </div>

    <div class="min-w-0 flex-1 pb-6 group-last/timeline-item:pb-0">
        <tk:text
            :attributes="$attributes->prefixed('title:')"
            :label="$title"
            :$size
            variant="strong"
            weight
        />

        @if (TALLKit::hasContent($time))
            <tk:text
                :attributes="$attributes->prefixed('time:')"
                :$size
                scale="small"
                variant="subtle"
            >
                <tk:time :value="$time" />
            </tk:text>
        @endif

        <tk:text
            :attributes="$attributes->prefixed('description:')"
            :label="$description"
            :$size
            variant="subtle"
        />

        @if ($slot->hasActualContent())
            <div class="mt-2">{{ $slot }}</div>
        @endif
    </div>
</li>
