@props([
    'inline' => null,
    'align' => null,
])
<div
    {{
        $attributes
            ->withDataKey('field')
            ->classes('min-w-0')
            ->when(
                $inline,
                fn ($attrs) => $attrs
                    ->withDataKey('field-inline', $align ?? '')
                    ->classes(
                        'grid gap-x-3',
                        match ($align) {
                            'justify-right', 'justify-left' => 'grid-cols-[1fr_auto]',
                            default => 'grid-cols-[auto_1fr]',
                        },
                    ),
                fn ($attrs) => $attrs->classes(
                    '
                        [&>[data-tallkit-label]]:mb-2 [&>[data-tallkit-label]:has(+[data-tallkit-text])]:mb-1.5
                        [&>[data-tallkit-label]+[data-tallkit-text]]:mt-0
                        [&>[data-tallkit-label]+[data-tallkit-text]]:mb-2
                        [&>*:not([data-tallkit-label])+[data-tallkit-text]]:mt-2
                        [&:not(:has([data-tallkit-field])):has([data-tallkit-control][disabled])>[data-tallkit-label]]:opacity-disabled
                        [&_[data-tallkit-error]]:mt-1.5
                    ',
                )
            )
    }}
>
    {{ $slot }}
</div>
