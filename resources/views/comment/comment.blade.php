@aware(['size'])
@props([
    'size' => null,
    'user' => null,
    'avatar' => null,
    'author' => null,
    'meta' => null,
    'time' => null,
    'actions' => null,
])
@php
    $author = TALLKit::hasContent($author) ? $author : data_get($user, 'name');
    $headerId = $attributes->get('id') ? $attributes->get('id').'-header' : TALLKit::stableId('comment-header');
@endphp
<article {{
    $attributes
        ->dataKey('comment')
        ->whereDoesntStartWith(['avatar:', 'author:', 'meta:', 'time:', 'body:', 'actions:'])
        ->merge(['aria-labelledby' => $headerId])
        ->classes('flex', TALLKit::gap(size: $size, mode: 'large'), TALLKit::fontSize(size: $size))
}}>
    {{-- The photo or the initials: an image URL, the user, or the author's name. --}}
    <tk:avatar
        :attributes="$attributes->prefixed('avatar:')
            ->merge(match (true) {
                is_string($avatar) && filled($avatar) => ['src' => e($avatar)],
                filled($user) => ['user' => $user],
                default => [],
            }, escape: false)
            ->merge(is_string($author) && filled($author) && ! $attributes->has('avatar:name') ? ['name' => e($author)] : [], escape: false)"
        :size="TALLKit::adjustSize(size: $size, move: -1)"
        class="shrink-0"
    />

    <div class="min-w-0 flex-1">
        <div
            id="{{ $headerId }}"
            class="flex flex-wrap items-baseline gap-x-1.5"
        >
            @if (TALLKit::hasContent($author))
                <span {{ $attributes->prefixed('author:')->classes('font-semibold text-zinc-800 dark:text-white') }}>{{ $author }}</span>
            @endif
            @if (TALLKit::hasContent($meta))
                <span {{ $attributes->prefixed('meta:')->classes('text-zinc-500 dark:text-zinc-400') }}>· {{ $meta }}</span>
            @endif
            @if (TALLKit::hasContent($time))
                <tk:time
                    :attributes="$attributes->prefixed('time:')->classes('text-zinc-500 dark:text-zinc-400', TALLKit::fontSize(size: TALLKit::adjustSize(size: $size, move: -1)))"
                    :value="$time"
                />
            @endif
        </div>

        {{-- The lines of the text keep their breaks. Written as one string so no break of the template reaches them. --}}
        @if ($slot->hasActualContent())
            {!! '<div '.$attributes->prefixed('body:')->classes('mt-1 whitespace-pre-line text-zinc-700 dark:text-zinc-200 [overflow-wrap:anywhere]').'>'.trim((string) $slot).'</div>' !!}
        @endif

        @if (TALLKit::hasContent($actions))
            <div {{ $attributes->prefixed('actions:')->classes('mt-2 flex flex-wrap items-center', TALLKit::gap(size: $size)) }}>
                {{ $actions }}
            </div>
        @endif
    </div>
</article>
