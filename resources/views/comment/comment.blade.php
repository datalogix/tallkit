@aware(['size', 'variant'])
@props([
    'size' => null,
    'variant' => null,
    'own' => false,
    'color' => null,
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
    // A variant from the group (or from an unrelated parent through @aware) counts only when it is one of these.
    $variant = in_array($variant, ['bubble', 'card', 'ghost'], true) ? $variant : null;
    // The current user's comment in a conversation: on the other side, in the accent color (or the solid one of color).
    $own = $variant === 'bubble' && filter_var($own, FILTER_VALIDATE_BOOLEAN);
    $colored = in_array($variant, ['bubble', 'card'], true) && TALLKit::isColor($color);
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
        ->classes(
            'flex',
            TALLKit::gap(size: $size, mode: $variant === 'ghost' ? null : 'large'),
            TALLKit::fontSize(size: $size),
            $own ? 'flex-row-reverse' : null,
            $variant === 'card'
            ? [
                TALLKit::roundedSize(size: $size, mode: 'large'),
                TALLKit::padding(size: $size, mode: 'large'),
                $colored
                ? 'tallkit-color-'.$color.' border border-(--tallkit-border) bg-(--tallkit-soft)'
                : 'border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800',
            ]
            : null,
        )
}}>
    {{-- The photo or the initials: an image URL, the user, or the author's name. Beside the name, it is decorative. --}}
    @if ($avatar !== false && $variant !== 'ghost')
        <tk:avatar
            :attributes="$attributes->prefixed('avatar:')
                ->merge(match (true) {
                    TALLKit::stringValue($avatar) !== null => ['src' => e($avatar)],
                    filled($user) => ['user' => $user],
                    default => [],
                }, escape: false)
                ->merge(TALLKit::stringValue($author) !== null && ! $attributes->has('avatar:name') ? ['name' => e($author)] : [], escape: false)
                ->merge($hasAuthor && ! $attributes->has('avatar:alt') ? ['alt' => ''] : [])"
            :size="TALLKit::adjustSize(size: $size, move: -1)"
            class="shrink-0"
        />
    @endif

    <div class="min-w-0 flex-1">
        @if ($headerId)
            <div
                id="{{ $headerId }}"
                @class(['flex flex-wrap items-baseline gap-x-1.5', 'justify-end' => $own])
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
            <div {{
                $attributes->prefixed('body:')
                    ->classes(
                        '[overflow-wrap:anywhere]',
                        $headerId ? ($variant === 'ghost' ? 'mt-0.5' : 'mt-1') : null,
                        match (true) {
                            $own && $colored => 'tallkit-color-'.$color.' bg-(--tallkit-solid) text-(--tallkit-on-solid)',
                            $own => 'bg-[var(--color-accent)] text-[var(--color-accent-foreground)]',
                            $variant === 'bubble' && $colored => 'tallkit-color-'.$color.' bg-(--tallkit-soft) text-(--tallkit-on-soft)',
                            $variant === 'bubble' => 'bg-zinc-100 text-zinc-800 dark:bg-white/10 dark:text-zinc-100',
                            default => 'text-zinc-700 dark:text-zinc-200',
                        },
                        $variant === 'bubble' ? ['w-fit max-w-full rounded-2xl px-3.5 py-2', $own ? 'ms-auto rounded-se-md' : 'rounded-ss-md'] : null,
                    )
            }}>
                @if (TALLKit::hasContent($body))
                    {!! nl2br(e(trim((string) $body))) !!}
                @endif
                {{ $slot }}
            </div>
        @endif

        @if (TALLKit::hasContent($actions))
            <div {{ $attributes->prefixed('actions:')->classes('mt-2 flex flex-wrap items-center', TALLKit::gap(size: $size), $own ? 'justify-end' : null) }}>
                {{ $actions }}
            </div>
        @endif

        @if (TALLKit::hasContent($replies))
            <div {{ $attributes->prefixed('replies:')->classes('mt-4') }}>{{ $replies }}</div>
        @endif
    </div>
</article>
