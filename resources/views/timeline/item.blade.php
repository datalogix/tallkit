@aware(['size', 'variant'])
@props([
    'size' => null,
    'variant' => null,
    'title' => null,
    'description' => null,
    'time' => null,
    'icon' => null,
    'color' => null,
    'author' => null,
    'meta' => null,
    'avatar' => null,
])
@php
    // A variant from the timeline (or from an unrelated parent through @aware) counts only when it is one of these.
    $card = $variant === 'card';
    $contentClass = $card
        ? TALLKit::classes(
            'min-w-0 flex-1 mb-6 border border-zinc-200 bg-white shadow-sm group-last/timeline-item:mb-0 group-[:has(+[hidden])]/timeline-item:mb-0 dark:border-zinc-700 dark:bg-zinc-800',
            TALLKit::roundedSize(size: $size, mode: 'large'),
            TALLKit::padding(size: $size, mode: 'large'),
        )
        : 'min-w-0 flex-1 pb-6 group-last/timeline-item:pb-0 group-[:has(+[hidden])]/timeline-item:pb-0';
@endphp
<li {{
    $attributes
        ->dataKey('timeline-item')
        ->whereDoesntStartWith(['marker:', 'title:', 'description:', 'time:', 'avatar:', 'author:'])
        ->classes('group/timeline-item flex', TALLKit::gap(size: $size, mode: 'large'))
}}>
    <div
        class="flex shrink-0 flex-col items-center {{ TALLKit::generateClassBySize(size: $size, name: 'w', values: ['5', '6', '7', '8', '9', '10', '12']) }}"
        aria-hidden="true"
    >
        @if ($card)
            {{-- The line down to the marker, which sits level with the card's first line: none above the first item. --}}
            <span class="{{ TALLKit::generateClassBySize(size: $size, name: 'h', values: ['2.5', '3', '3.5', '4', '5', '6', '7']) }} w-px shrink-0 bg-zinc-200 group-first/timeline-item:invisible dark:bg-white/10"></span>
        @endif
        @if (TALLKit::hasContent($avatar))
            {{-- A person's event: their avatar in place of the marker. A string is the image, anything else the user. --}}
            <tk:avatar
                :attributes="$attributes->prefixed('avatar:')
                    ->merge(is_string($avatar) ? ['src' => e($avatar)] : ['user' => $avatar], escape: false)
                    ->merge(TALLKit::stringValue($author) !== null && ! $attributes->has('avatar:name') ? ['name' => e($author)] : [], escape: false)"
                :size="TALLKit::adjustSize(size: $size, move: -1)"
                class="shrink-0"
            />
        @elseif (TALLKit::hasContent($icon))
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

        <span class="mt-1 w-px flex-1 bg-zinc-200 group-last/timeline-item:hidden group-[:has(+[hidden])]/timeline-item:hidden dark:bg-white/10"></span>
    </div>

    <div class="{{ $contentClass }}">
        @if (TALLKit::hasContent($author))
            {{-- Who did it, in bold, then a note such as their role, and what they did, muted: "Ana · team commented". --}}
            <tk:text
                :attributes="$attributes->prefixed('title:')"
                :$size
                variant="subtle"
            >
                <span {{ $attributes->prefixed('author:')->classes('font-semibold text-zinc-800 dark:text-white') }}>{{ $author }}</span>
                @if (TALLKit::hasContent($meta))
                    · {{ $meta }}
                @endif
                @if (TALLKit::hasContent($title))
                    {{ TALLKit::translate($title) }}
                @endif
            </tk:text>
        @else
            <tk:text
                :attributes="$attributes->prefixed('title:')"
                :label="$title"
                :$size
                variant="strong"
                weight
            />
        @endif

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
