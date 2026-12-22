@props([
    'size' => null,
    // Read by the comments inside through @aware, the replies' groups included.
    'variant' => null,
    'reply' => null,
])
<section {{
    $attributes
        ->dataKey('comment-group')
        ->whereDoesntStartWith(['reply:'])
        ->classes(TALLKit::spaceBlock(size: $size, mode: 'large'))
}}>
    {{ $slot }}

    @if (TALLKit::hasContent($reply))
        <div {{
            $attributes->prefixed('reply:')
                ->classes('border-t border-zinc-200 pt-4 dark:border-white/10')
        }}>
            {{ $reply }}
        </div>
    @endif
</section>
