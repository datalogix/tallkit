@aware(['size'])
@props([
    'size' => null,
    'user' => null,
    'avatar' => null,
    'author' => null,
    'meta' => null,
    'time' => null,
    'body' => null,
    'actions' => null,
    'replies' => null,
])
@php
    $author = TALLKit::hasContent($author) ? $author : data_get($user, 'name');
    $hasAuthor = TALLKit::hasContent($author);
    $hasMeta = TALLKit::hasContent($meta);
    $hasTime = TALLKit::hasContent($time);
    // Without any of them there is no header, and nothing to name the article by.
    $headerId = $hasAuthor || $hasMeta || $hasTime ? ($attributes->get('id') ? $attributes->get('id').'-header' : TALLKit::stableId('comment-header')) : null;
@endphp
<article {{
    $attributes
        ->dataKey('comment')
        ->whereDoesntStartWith(['avatar:', 'author:', 'meta:', 'time:', 'body:', 'actions:', 'replies:'])
        ->merge($headerId ? ['aria-labelledby' => $headerId] : [])
        ->classes('flex', TALLKit::gap(size: $size, mode: 'large'), TALLKit::fontSize(size: $size))
}}>
    {{-- The photo or the initials: an image URL, the user, or the author's name. Beside the name, it is decorative. --}}
    @if ($avatar !== false)
        <tk:avatar
            :attributes="$attributes->prefixed('avatar:')
                ->merge(match (true) {
                    is_string($avatar) && filled($avatar) => ['src' => e($avatar)],
                    filled($user) => ['user' => $user],
                    default => [],
                }, escape: false)
                ->merge(is_string($author) && filled($author) && ! $attributes->has('avatar:name') ? ['name' => e($author)] : [], escape: false)
                ->merge($hasAuthor && ! $attributes->has('avatar:alt') ? ['alt' => ''] : [])"
            :size="TALLKit::adjustSize(size: $size, move: -1)"
            class="shrink-0"
        />
    @endif

    <div class="min-w-0 flex-1">
        @if ($headerId)
            <div
                id="{{ $headerId }}"
                class="flex flex-wrap items-baseline gap-x-1.5"
            >
                @if ($hasAuthor)
                    <span {{ $attributes->prefixed('author:')->classes('font-semibold text-zinc-800 dark:text-white') }}>{{ $author }}</span>
                @endif
                @if ($hasMeta)
                    <span {{ $attributes->prefixed('meta:')->classes('text-zinc-500 dark:text-zinc-400') }}>
                        @if ($hasAuthor)
                            <span aria-hidden="true">·</span>
                        @endif
                        {{ $meta }}
                    </span>
                @endif
                @if ($hasTime)
                    <tk:time
                        :attributes="$attributes->prefixed('time:')->classes('text-zinc-500 dark:text-zinc-400', TALLKit::fontSize(size: TALLKit::adjustSize(size: $size, move: -1)))"
                        :value="$time"
                    />
                @endif
            </div>
        @endif

        {{-- The body prop is plain text and keeps its line breaks; the slot is HTML and renders as written. --}}
        @if (TALLKit::hasContent($body) || $slot->hasActualContent())
            <div {{ $attributes->prefixed('body:')->classes('text-zinc-700 dark:text-zinc-200 [overflow-wrap:anywhere]', $headerId ? 'mt-1' : null) }}>
                @if (TALLKit::hasContent($body))
                    {!! nl2br(e(trim((string) $body))) !!}
                @endif
                {{ $slot }}
            </div>
        @endif

        @if (TALLKit::hasContent($actions))
            <div {{ $attributes->prefixed('actions:')->classes('mt-2 flex flex-wrap items-center', TALLKit::gap(size: $size)) }}>
                {{ $actions }}
            </div>
        @endif

        @if (TALLKit::hasContent($replies))
            <div {{ $attributes->prefixed('replies:')->classes('mt-4') }}>{{ $replies }}</div>
        @endif
    </div>
</article>
