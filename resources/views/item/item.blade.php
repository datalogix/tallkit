@aware(['size'])
@props([
    'size' => null,
    'icon' => null,
    'title' => null,
    'description' => null,
    'actions' => null,
    'unread' => null,
])
@php
    // A linked row makes its title the link and stretches it over the row, so the controls in the actions stay clickable above it.
    $linkKeys = ['href', 'route', 'parameters', 'navigate', 'external', 'target', 'rel', 'download', 'current', 'exact', 'match-query', 'matchQuery', 'confirm'];
    $link = $attributes->filter(fn ($value, $key) => in_array($key, $linkKeys, true) || Str::startsWith($key, 'wire:navigate'));
    $linked = filled($link->get('href')) || filled($link->get('route'));
    // A row with an action does the same with a button. Without a title the action stays on the row, as it did.
    $action = $attributes->filter(fn ($value, $key) => $key === 'action' || Str::startsWith($key, 'wire:click'));
    $acting = ! $linked && $action->isNotEmpty() && TALLKit::hasContent($title);
    $stretched = $linked || $acting;
    $target = match (true) {
        $linked => $link->getAttributes(),
        $acting => [...$action->getAttributes(), ...$link->only('confirm')->getAttributes(), 'type' => 'button'],
        default => [],
    };
@endphp
<tk:content
    :attributes="$attributes->withProps(get_defined_vars(), ['icon' => null, 'title' => null, 'description' => null])
        ->except([...array_keys($link->getAttributes()), ...($acting ? array_keys($action->getAttributes()) : [])])
        ->whereDoesntStartWith(['bullet:'])
        ->dataKey('item')
        ->merge(['container:class' => 'min-w-48', 'title:size' => TALLKit::adjustSize(size: $size), 'description:variant' => 'subtle'])
        ->when($stretched, fn ($attrs) => $attrs->except(['title:class', 'actions:class'])->merge([
            ...collect($target)->mapWithKeys(fn ($value, $key) => ['title:'.$key => $value])->all(),
            'title:'.TALLKit::dataKey('item-link') => true,
            'title:class' => trim(($acting ? 'cursor-pointer ' : '').'outline-none after:absolute after:inset-0 after:rounded-[inherit] '.$attrs->get('title:class')),
            'actions:class' => trim('[&_:is(a,button,input,select,textarea,label)]:relative [&_:is(a,button,input,select,textarea,label)]:z-10 '.$attrs->get('actions:class')),
        ], escape: false))
        ->classes(
            'flex-wrap',
            TALLKit::padding(size: $size, mode: 'large'),
            '[:not([data-tallkit-item-group])>&]:rounded-lg [:not([data-tallkit-item-group])>&]:border [:not([data-tallkit-item-group])>&]:border-zinc-200 dark:[:not([data-tallkit-item-group])>&]:border-white/10',
            $stretched ? '
                relative min-h-11 transition-colors
                hover:bg-zinc-50 dark:hover:bg-white/5
                has-[[data-tallkit-item-link]:focus-visible]:tallkit-focus-outline has-[[data-tallkit-item-link]:focus-visible]:-outline-offset-2
            ' : null,
        )
    "
    :$size
    :$actions
>
    {{ $slot }}

    {{-- Unread: a dot after the actions, and the word for screen readers, which read it after the title. --}}
    @if ($unread)
        <x-slot:actions>
            {{ $actions }}
            <span
                {{
                    $attributes->prefixed('bullet:')
                        ->classes('block shrink-0 rounded-full bg-accent', TALLKit::widthHeight(size: $size, mode: 'smallest'))
                }}
                aria-hidden="true"
            ></span>
            <span class="sr-only">{{ __('(unread)') }}</span>
        </x-slot:actions>
    @endif
</tk:content>
