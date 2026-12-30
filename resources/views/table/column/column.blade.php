@aware(['dense', 'draggable' => null, 'resizable' => null, 'toggleable' => null, 'pinnable' => null, 'stack' => null])
@props([
    'name' => null,
    'label' => null,
    'sortable' => null,
    'sortableAction' => null,
    'sortableHref' => null,
    'align' => null,
    'sticky' => null,
    'draggable' => null,
    'resizable' => null,
    'toggleable' => null,
    'pinnable' => null,
    'hidden' => null,
])
@php
    if ($sortable === true && $sortableAction === null && $sortableHref === null) {
        $sortByColumn = (string) ($name ?? $label);
        [$currentSortBy, $currentDirection] = TALLKit::tableSortState();
        $isCurrentColumn = $currentSortBy !== null && $currentSortBy === $sortByColumn;

        $sortable = $isCurrentColumn ? $currentDirection : true;
        $nextDirection = $isCurrentColumn && $currentDirection === 'asc' ? 'desc' : 'asc';
        $sortableAction = TALLKit::tableSortAction($sortByColumn, $nextDirection);
        $sortableHref = $sortableAction === null ? TALLKit::tableSortHref($sortByColumn, $nextDirection) : null;
    }

    $key = $attributes->get(TALLKit::dataKey('column-key'), $name);

    // Inside Livewire a sort link keeps the scroll; the focus comes back to the header once the table is redrawn.
    $sortLink = $sortable && $sortableAction === null && TALLKit::hasContent($sortableHref);
    $sortKey = (string) ($key ?? $sortByColumn ?? '');
    $sortLinkAttributes = $sortable && $sortKey !== '' && TALLKit::hasContent($sortableHref ?? $sortableAction) ? [
        TALLKit::dataKey('refocus') => 'sort',
        TALLKit::dataKey('refocus-sort') => e($sortKey),
    ] : [];

    if ($sortLink && TALLKit::isRenderingLivewire()) {
        $sortLinkAttributes += ['wire:navigate.preserve-scroll' => true, 'wire:current.ignore' => true];
    }
    $isColumn = $key !== null && $key !== '';
    $isPinned = $sticky === 'left';
    $canPin = $isColumn && (bool) $pinnable;
    $canDrag = $isColumn && (bool) $draggable && (! $isPinned || $canPin);
    $canResize = $isColumn && (bool) $resizable;
    $canHide = $isColumn && (bool) $toggleable;
    $columnName = $canHide || $canResize ? TALLKit::plainText($label, $slot, Str::headline((string) $key)) : '';

    $columnAttributes = TALLKit::tableColumnAttributes(
        name: $isColumn ? (string) $key : null,
        toggleable: (bool) $toggleable,
        hidden: (bool) $hidden,
        sticky: $sticky,
        pinnable: $canPin,
    )->merge([
        TALLKit::dataKey('column-draggable') => $canDrag ? true : null,
        TALLKit::dataKey('column-resizable') => $canResize ? true : null,
        TALLKit::dataKey('column-pinnable') => $canPin ? true : null,
        TALLKit::dataKey('column-toggleable') => $canHide ? true : null,
        TALLKit::dataKey('column-label') => $canHide ? e($columnName) : null,
        'x-sort:item' => $canDrag ? Js::from($key) : null,
        'class' => $canResize ? 'relative' : null,
    ], escape: false);

    $gripAttributes = TALLKit::attributesMerge(['x-show' => $canPin ? '! isColumnPinned('.Js::from($key).')' : null]);

    $hasHandle = isset($handle) && TALLKit::hasContent($handle);
    $hasControls = $canPin || $canDrag || $canResize || $canHide || $hasHandle;
@endphp
<th
    scope="col"
    {{
        $attributes->whereDoesntStartWith(['container:'])
            ->classes([
                'py-4 px-6' => ! $dense,
                'p-2.5' => $dense,
                'tallkit-table-sticky-column' => $sticky && ! $isPinned,
                '[:where(&)]:font-medium [:where(&)]:text-sm',
                TALLKit::neutralText(variant: 'strong', prefix: '[:where(&)]:'),
            ])
            ->merge($columnAttributes->getAttributes(), escape: false)
            ->merge([
                'aria-sort' => match ($sortable) {
                    'asc' => 'ascending',
                    'desc' => 'descending',
                    true => 'none',
                    default => false,
                },
            ])
            ->merge(TALLKit::tableStacked($stack) ? ['role' => 'columnheader'] : [])
    }}
>
    @if ($hasControls)
        <div class="flex items-center gap-2">
    @endif

    <tk:element
        as="div"
        :attributes="$attributes->prefixed('container:')->except('as')
            ->merge($sortLinkAttributes, escape: false)
            ->classes([
                'flex w-full',
                'group/sortable' => $sortable,
                match ($align) {
                    'center' => 'text-center justify-center',
                    'right' => 'text-end justify-end',
                    default => 'text-start justify-start',
                }
            ])
        "
        :label="$label ?? TALLKit::labelFromName($name)"
        :href="$sortable ? $sortableHref : null"
        :action="$sortable ? $sortableAction : null"
        :navigate="$sortLink && TALLKit::isRenderingLivewire() ? false : null"
        :iconTrailing="match ($sortable) {
            true => 'mdi:chevron-up-down',
            'desc' => 'mdi:chevron-down',
            'asc' => 'mdi:chevron-up',
            default => false
        }"
        icon-trailing:class="opacity-60 group-hover/sortable:opacity-100"
        icon-trailing:size="xs"
    >
        {{ $slot }}
    </tk:element>

    @if ($hasControls)
        @if ($canPin)
            <button
                type="button"
                x-on:click="columnTogglePin({{ Js::from($key) }})"
                x-bind:aria-pressed="isColumnPinned({{ Js::from($key) }})"
                x-bind:aria-label="isColumnPinned({{ Js::from($key) }}) ? {{ Js::from(__('Unpin :name column', ['name' => $columnName])) }} : {{ Js::from(__('Pin :name column', ['name' => $columnName])) }}"
                class="focus-visible:tallkit-focus-outline cursor-pointer rounded-sm opacity-60 hover:opacity-100 focus-visible:opacity-100 aria-pressed:opacity-100"
            >
                <span
                    x-cloak
                    x-show="! isColumnPinned({{ Js::from($key) }})"
                >
                    <tk:icon
                        icon="mdi:pin-outline"
                        size="xs"
                    />
                </span>
                <span
                    x-cloak
                    x-show="isColumnPinned({{ Js::from($key) }})"
                >
                    <tk:icon
                        icon="mdi:pin"
                        size="xs"
                    />
                </span>
            </button>
        @endif

        @if ($canDrag)
            <span
                x-sort:handle
                {{ $gripAttributes->merge(['title' => __('Move column')]) }}
                aria-hidden="true"
                class="cursor-grab opacity-60 hover:opacity-100 active:cursor-grabbing"
            >
                <tk:icon
                    icon="tabler:grip-vertical"
                    size="xs"
                />
            </span>
        @endif

        @if ($canResize)
            <span
                x-on:pointerdown="columnResizeStart({{ Js::from($key) }}, $event)"
                x-on:dblclick="columnResizeFit({{ Js::from($key) }})"
                x-on:keydown="columnResizeKey({{ Js::from($key) }}, $event)"
                x-bind:aria-valuenow="columnResizeValue({{ Js::from($key) }}, $el)"
                tabindex="0"
                role="separator"
                aria-orientation="vertical"
                aria-valuemin="0"
                aria-label="{{ __('Resize :name column', ['name' => $columnName]) }}"
                class="focus-visible:bg-focus focus-visible:tallkit-focus-outline absolute inset-y-0 end-0 w-1.5 cursor-col-resize touch-none outline-none select-none hover:bg-zinc-500/30 active:bg-zinc-500/50 dark:hover:bg-white/30 dark:active:bg-white/50"
            ></span>
        @endif

        @if ($canHide)
            <button
                type="button"
                x-on:click="columnHide({{ Js::from($key) }})"
                aria-label="{{ __('Hide :name column', ['name' => $columnName]) }}"
                {{ TALLKit::dataKey('column-hide') }}
                class="focus-visible:tallkit-focus-outline cursor-pointer rounded-sm opacity-60 hover:opacity-100 focus-visible:opacity-100"
            >
                <tk:icon
                    icon="mdi:eye-off"
                    size="xs"
                />
            </button>
        @endif

        @if ($hasHandle)
            {{ $handle }}
        @endif
        </div>
    @endif
</th>
