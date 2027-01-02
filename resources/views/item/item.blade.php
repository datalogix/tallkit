@aware(['size', 'sortable'])
@props([
    'size' => null,
    'sortable' => null,
    'key' => null,
    'icon' => null,
    'title' => null,
    'description' => null,
    'actions' => null,
    'read' => null,
    'readAction' => null,
])
@php
    $unread = $read === false;
    $isRead = ! $unread && filled($read);
    // An int isn't taken as a timestamp: :read="1" marks the row read, as true does.
    $readTime = $isRead && ! is_int($read) ? TALLKit::parseDate($read) : null;

    $markable = $unread && TALLKit::hasContent($readAction);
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
    // The state the screen readers read after the row's text. A link or a button over the row is named by the title alone, so it points at it too.
    $stateId = $stretched && ($unread || $readTime) ? TALLKit::stableId('item-state') : null;
    // Only a row with a key moves in a sortable group: the key is what the new order holds.
    $sortKey = filter_var($sortable, FILTER_VALIDATE_BOOLEAN) && is_scalar($key) && $key !== '' ? (string) $key : null;
    $sortName = $sortKey !== null ? (TALLKit::plainText($title) ?: $sortKey) : null;
@endphp
<tk:content
    :attributes="$attributes->withProps(get_defined_vars(), ['icon' => null, 'title' => null, 'description' => null])
        ->except([...array_keys($link->getAttributes()), ...($acting ? array_keys($action->getAttributes()) : [])])
        ->whereDoesntStartWith(['bullet:', 'read:', 'handle:'])
        ->withDataKey('item')
        ->withDataKey('item-unread', $unread)
        ->when($sortKey !== null, fn ($attrs) => $attrs->withDataKey('sortable-item', $sortKey)->withDataKey('sortable-name', $sortName)->merge([
            'x-sort:item' => Js::from($sortKey),
            // The icon slot holds the handle, a button: it must stay in the accessibility tree.
            'icon:aria-hidden' => false,
            'icon:class' => 'flex items-center '.TALLKit::gap(size: $size, mode: 'small'),
        ]))
        ->merge(['container:class' => 'min-w-48', 'title:size' => TALLKit::shiftSize(size: $size), 'description:variant' => 'subtle'])
        ->when($isRead, fn ($attrs) => $attrs->merge(['title:class' => trim('[:where(&)]:font-normal '.$attrs->get('title:class'))], escape: false))
        ->when($stretched, fn ($attrs) => $attrs->except(['title:class', 'actions:class', ...($stateId ? ['title:aria-describedby'] : [])])->merge([
            ...collect($target)->mapWithKeys(fn ($value, $key) => ['title:'.$key => $value])->all(),
            'title:'.TALLKit::dataKey('item-link') => true,
            ...($stateId ? ['title:aria-describedby' => TALLKit::describedBy($attrs->get('title:aria-describedby'), $stateId)] : []),
            'title:class' => trim(($acting ? 'cursor-pointer ' : '').'outline-none after:absolute after:inset-0 after:rounded-[inherit] '.$attrs->get('title:class')),
            'actions:class' => trim('[&_:is(a,button,input,select,textarea,label)]:relative [&_:is(a,button,input,select,textarea,label)]:z-10 '.$attrs->get('actions:class')),
        ], escape: false))
        ->classes(
            'flex-wrap',
            $markable ? 'group/item' : null,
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

    @if ($sortKey !== null)
        <x-slot:icon>
            <tk:button
                :attributes="$attributes->prefixed('handle:')->withDataKey('sortable-handle')->classes('relative z-10 cursor-grab active:cursor-grabbing')"
                :size="TALLKit::shiftSize(size: $size, move: -1)"
                variant="ghost"
                icon="tabler:grip-vertical"
                :aria-label="TALLKit::translated(__('Move :name', ['name' => $sortName]))"
                :aria-description="__(
                    'Press Space to grab the row, the arrow keys to move it and Space again to drop it. Alt with the arrow keys moves it at once.',
                )"
                :aria-pressed="'false'"
                x-sort:handle
            />
            @if (TALLKit::isSlot(slot: $icon) && TALLKit::hasContent($icon))
                <span aria-hidden="true">{{ $icon }}</span>
            @elseif (TALLKit::hasContent($icon))
                <tk:icon
                    :attributes="$attributes->prefixed('icon:')"
                    :$icon
                    :$size
                />
            @endif
        </x-slot:icon>
    @endif

    {{-- After the actions: the dot of an unread row (or, with read-action, a button that takes its place on hover), and the state for screen readers. --}}
    @if ($unread || $readTime)
        <x-slot:actions>
            {{ $actions }}

            @if ($unread)
                @if ($markable)
                    <span class="relative flex shrink-0 items-center justify-center">
                @endif
                <span
                    {{
                        $attributes->prefixed('bullet:')
                            ->classes(
                                'block shrink-0 rounded-full bg-accent',
                                TALLKit::widthHeight(size: $size, mode: 'smallest'),
                                $markable ? 'absolute inset-0 m-auto group-hover/item:hidden group-focus-within/item:hidden pointer-coarse:hidden' : null,
                            )
                    }}
                    aria-hidden="true"
                ></span>

                @if ($markable)
                    <tk:button
                        :attributes="$attributes->prefixed('read:')
                                ->classes('opacity-0 group-hover/item:opacity-100 group-focus-within/item:opacity-100 pointer-coarse:opacity-100')"
                        :size="TALLKit::shiftSize(size: $size, move: -1)"
                        variant="ghost"
                        icon="mdi:check-circle-outline"
                        tooltip="Mark as read"
                        :action="$readAction"
                        x-on:click.stop=""
                    />
                    </span>
                @endif
            @endif
            <span
                @if ($stateId) id="{{ $stateId }}" @endif
                class="sr-only"
            >{{ $unread ? __('(unread)') : __('(read :time)', ['time' => TALLKit::relativeTime($readTime)]) }}</span>
        </x-slot:actions>
    @endif
</tk:content>
