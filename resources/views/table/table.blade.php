@props([
    'resource' => null,
    'rows' => null,
    'cols' => null,
    'pagination' => null,
    'sortable' => null,
    'border' => null,
    'dense' => null,
    'striped' => null,
    'hover' => null,
    'verticalLines' => null,
    'horizontalLines' => null,
    'sticky' => null,
    'draggable' => null,
    'resizable' => null,
    'toggleable' => null,
    'pinnable' => null,
    'persist' => null,
    'columnMinWidth' => null,
    'columnMaxMinWidth' => null,
    'rowSelection' => null,
    'selectAll' => null,
    'rowKey' => null,
    'noRecords' => null,
    'footer' => null,
    'idColumn' => null,
    'mapRelationsColumn' => null,
    'expanded' => null,
    'rowExpanded' => null,
    'tree' => null,
    'stack' => null,
    'toolbar' => null,
    'bulkActions' => null,
    'total' => null,
    'maxSelection' => null,
])
@php
    $attributes = $attributes->filter(fn ($value, $key) => ! preg_match('/^(row|col)_/', $key));

    $slotHas = fn (string $tag) => Str::contains($slot, '<'.$tag, true);
    $cols = collect($cols);
    $rows ??= is_string($resource) ? TALLKit::makeModel($resource) : $resource;

    // Full class names: a compiled view has no use statements, and instanceof an unknown class is just false.
    $query = match (true) {
        $rows instanceof \Illuminate\Database\Eloquent\Model => $rows->newQuery(),
        $rows instanceof \Illuminate\Database\Eloquent\Builder,
        $rows instanceof \Illuminate\Database\Query\Builder,
        $rows instanceof \Illuminate\Database\Eloquent\Relations\Relation => $rows,
        default => null,
    };

    $rows = match (true) {
        $query !== null => (! $query instanceof \Illuminate\Database\Query\Builder ? TALLKit::applyTableSort($query, $cols, (bool) $sortable) : $query)->paginate(),
        $rows instanceof \Illuminate\Contracts\Pagination\Paginator => $rows,
        $rows instanceof \Illuminate\Contracts\Pagination\CursorPaginator => $rows,
        $rows === null => null,
        default => collect($rows),
    };

    if ($cols->isEmpty() && ($rows?->isNotEmpty() || $query !== null && ! $query instanceof \Illuminate\Database\Query\Builder)) {
        $cols = collect(TALLKit::tableDefaultColumns($rows?->first() ?? $query->getModel()));
    } elseif ($idColumn === null) {
        $idColumn = true;
    }

    $cols = collect(TALLKit::tableColumns($cols, sortable: (bool) $sortable, idColumn: (bool) $idColumn, mapRelationsColumn: $mapRelationsColumn ?? true));
    $treeKey = $tree === true ? 'children' : (is_string($tree) && $tree !== '' ? $tree : null);
    $cols = $treeKey ? $cols->except($treeKey) : $cols;

    $hasRowExpanded = isset($expanded) || isset($rowExpanded) || Str::contains($slot, 'data-role="row-expanded"', true);
    $hasBulkActions = TALLKit::hasContent($bulkActions);
    $hasToolbar = TALLKit::hasContent($toolbar);
    // The empty state names the toolbar's search when it found nothing.
    $toolbarSearch = $hasToolbar && preg_match('/\s'.preg_quote(TALLKit::dataKey('table-toolbar-search'), '/').'="([^"]*)"/', (string) $toolbar, $toolbarSearchMatch)
        ? html_entity_decode($toolbarSearchMatch[1], ENT_QUOTES)
        : null;
    $hasRowSelection = $rowSelection || Str::contains($slot, 'data-role="row-selection"', true) || $selectAll || $hasBulkActions;
    $colspan = max(1, $cols->count() + ($hasRowSelection ? 1 : 0) + ($hasRowExpanded ? 1 : 0));

    // "Select all :count results" reaches past this page, so only while every result fits under maxSelection.
    $selectTotal = match (true) {
        ! $hasBulkActions => null,
        $total === true => $rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $rows->total() : null,
        is_numeric($total) => (int) $total,
        default => null,
    };
    $maxSelection = $hasRowSelection && is_numeric($maxSelection) ? (int) $maxSelection : null;
    $allSelectable = $maxSelection === null || ($selectTotal !== null && $selectTotal <= $maxSelection);

    $hasPinnedColumns = Str::contains($slot, TALLKit::dataKey('column-sticky'), true) || Str::contains($slot, TALLKit::dataKey('column-pinnable'), true) || $cols->contains(fn ($col) => data_get($col, 'sticky') === 'left');
    $hasColumnFeatures = $draggable || $resizable || $toggleable || $pinnable || $hasPinnedColumns;

    $tableData = $hasRowSelection || $hasRowExpanded || $hasColumnFeatures || $treeKey || $hasToolbar
        ? ['x-data' => 'table('.Js::from(array_filter([
            'draggable' => (bool) $draggable,
            'resizable' => (bool) $resizable,
            'toggleable' => (bool) $toggleable,
            'pinnable' => (bool) $pinnable,
            'persist' => $persist,
            'minColumnWidth' => $columnMinWidth,
            'maxMinColumnWidth' => $columnMaxMinWidth,
            'maxSelection' => $maxSelection,
        ], fn ($value) => $value !== null && $value !== false) + ($allSelectable ? [] : ['allSelectable' => false])).')']
        : [];

    $stackClass = match (TALLKit::tableStacked($stack) ? $stack : null) {
        true => 'tallkit-table-stack',
        'sm' => 'max-sm:tallkit-table-stack',
        'md' => 'max-md:tallkit-table-stack',
        'lg' => 'max-lg:tallkit-table-stack',
        'xl' => 'max-xl:tallkit-table-stack',
        '2xl' => 'max-2xl:tallkit-table-stack',
        default => null,
    };
    $stackCell = fn ($key, $col, bool $first) => match (true) {
        $stackClass === null => [],
        $first => [TALLKit::dataKey('cell-title') => true],
        default => ['heading' => data_get($col, 'label', TALLKit::labelFromName((string) data_get($col, 'name', $key)))],
    };

    if ($hasBulkActions) {
        $canSelectAll = $selectTotal !== null && $allSelectable;
        // Past maxSelection, a message says why the rows can't be checked or why "Select all" is not there.
        $selectionLimitShow = collect([
            'selectionFull',
            $selectTotal !== null && ! $allSelectable ? 'selectAllChecked && selectedIds.length < '.Js::from($selectTotal) : null,
        ])->filter()->implode(' || ');
        $selectionText = ($canSelectAll ? 'selectionAll ? '.TALLKit::jsTranslate('All :count results selected', ['count' => Js::from(TALLKit::formatNumber($selectTotal))]).' : ' : '')
            .TALLKit::jsTranslateChoice(':count row selected|:count rows selected', 'selectedIds.length');
    }

    $tableAttributes = array_filter([
        'role' => $stackClass ? 'table' : null,
        'x-bind:style' => $resizable || $pinnable || $hasPinnedColumns ? 'columnTableStyle()' : null,
        'x-bind:'.TALLKit::dataKey('column-resized') => $resizable ? 'columnResizeActive()' : null,
    ]);
@endphp
<div
    {{
        $attributes->prefixed('container:')
            ->withDataKey('table-container')
            ->classes([
                'overflow-hidden',
                'border border-zinc-800/10 dark:border-white/20 rounded-md' => $dense || $border,
                // In a flush card the table runs edge to edge: the card draws the border, and the first and last cells line up with its title.
                '
                    [[data-tallkit-card-flush]>&]:rounded-[inherit] [[data-tallkit-card-flush]>&]:border-0
                    [[data-tallkit-card-flush]>&_th:first-child]:ps-(--tallkit-card-padding)! [[data-tallkit-card-flush]>&_td:first-child]:ps-(--tallkit-card-padding)!
                    [[data-tallkit-card-flush]>&_th:last-child]:pe-(--tallkit-card-padding)! [[data-tallkit-card-flush]>&_td:last-child]:pe-(--tallkit-card-padding)!
                    [[data-tallkit-card-flush]>&_[data-tallkit-pagination-container]]:px-(--tallkit-card-padding)
                ',
            ])
            ->merge($tableData)
    }}
>
    @if ($hasToolbar)
        <div {{
            $attributes->prefixed('toolbar:')
                ->withDataKey('table-toolbar-area')
                ->classes(
                    $dense || $border ? 'p-2.5' : 'pb-4',
                    '[[data-tallkit-card-flush]>*>&]:px-(--tallkit-card-padding)',
                )
        }}>
            {{ $toolbar }}
        </div>
    @endif

    @if ($hasBulkActions)
        <span
            class="sr-only"
            role="status"
            x-text="selectedIds.length > 0 ? {{ $selectionText }} : ''"
        ></span>

        <div
            {{
                $attributes->prefixed('bulk-actions:')
                    ->withDataKey('table-bulk-actions')
                    ->classes(
                        '
                            flex flex-wrap items-center gap-2 py-2
                            bg-zinc-50 dark:bg-white/5
                            border-y border-zinc-800/10 dark:border-white/20
                            [[data-tallkit-card-flush]>*>&]:px-(--tallkit-card-padding)
                        ',
                        $dense ? 'px-2.5' : 'px-6',
                    )
            }}
            x-show="selectedIds.length > 0"
            x-cloak
        >
            <span
                {{ $attributes->prefixed('selection-count:')->classes('text-sm font-medium', TALLKit::neutralText(variant: 'strong')) }}
                aria-hidden="true"
                x-text="{{ $selectionText }}"
            ></span>

            @if ($canSelectAll)
                <tk:button
                    :attributes="$attributes->prefixed('select-all-results:')"
                    x-show="selectAllChecked && ! selectionAll && selectedIds.length < {{ Js::from($selectTotal) }}"
                    x-on:click="
                        selectAllResults();
                        $nextTick(() => selectionAll && $root.querySelector('[{{ TALLKit::dataKey('table-clear-selection') }}]')?.focus());
                    "
                    :label="TALLKit::translated(__('Select all :count results', ['count' => TALLKit::formatNumber($selectTotal)]))"
                    variant="ghost"
                    size="sm"
                />
            @endif

            @if ($maxSelection !== null)
                <tk:text
                    x-show="{{ $selectionLimitShow }}"
                    variant="subtle"
                    size="sm"
                >
                    {{ trans_choice('At most :max result can be selected at once.|At most :max results can be selected at once.', $maxSelection, ['max' => TALLKit::formatNumber($maxSelection)]) }}
                </tk:text>
            @endif

            <tk:button
                :attributes="$attributes->prefixed('clear-selection:')->withDataKey('table-clear-selection')"
                x-on:click="
                    resetSelection();
                    $nextTick(() =>
                        (
                            $root.querySelector('thead input[type=checkbox]:not(:disabled)') ??
                            $root.querySelector('tbody [data-role=row-selection]:not(:disabled)')
                        )?.focus(),
                    );
                "
                label="Clear selection"
                variant="ghost"
                size="sm"
            />

            <div class="ms-auto flex flex-wrap items-center gap-2">{{ $bulkActions }}</div>
        </div>
    @endif

    @if ($maxSelection !== null && ! $hasBulkActions)
        {{-- Without the bulk actions bar, the capped rows still need a reason and a way out. --}}
        <span
            class="sr-only"
            role="status"
            x-text="selectionFull ? {{ Js::from(trans_choice('At most :max result can be selected at once.|At most :max results can be selected at once.', $maxSelection, ['max' => TALLKit::formatNumber($maxSelection)])) }} : ''"
        ></span>

        <div
            {{
                $attributes->prefixed('selection-limit:')
                    ->withDataKey('table-selection-limit')
                    ->classes(
                        'flex flex-wrap items-center gap-2 py-2 [[data-tallkit-card-flush]>*>&]:px-(--tallkit-card-padding)',
                        $dense ? 'px-2.5' : 'px-6',
                    )
            }}
            x-show="selectionFull"
            x-cloak
        >
            <tk:text
                aria-hidden="true"
                variant="subtle"
                size="sm"
            >
                {{ trans_choice('At most :max result can be selected at once.|At most :max results can be selected at once.', $maxSelection, ['max' => TALLKit::formatNumber($maxSelection)]) }}
            </tk:text>

            <tk:button
                :attributes="$attributes->prefixed('clear-selection:')"
                x-on:click="
                    resetSelection();
                    $nextTick(() => $root.querySelector('tbody [data-role=row-selection]:not(:disabled)')?.focus());
                "
                label="Clear selection"
                variant="ghost"
                size="sm"
            />
        </div>
    @endif

    @if ($toggleable)
        <div
            {{ $attributes->prefixed('hidden-columns:')->classes('flex justify-end p-2') }}
            x-show="Object.values(columnVisibility).includes(false)"
            x-cloak
        >
            <tk:button
                :attributes="$attributes->prefixed('show-columns:')"
                x-ref="showColumns"
                x-on:click="columnResetVisibility(); $nextTick(() => $root.querySelector({{ Js::from(TALLKit::dataSelector('column-hide')) }})?.focus())"
                variant="ghost"
                size="sm"
                icon="mdi:eye"
            >
                <span x-text="{{ TALLKit::jsTranslateChoice('Show :count hidden column|Show :count hidden columns', 'Object.values(columnVisibility).filter((visible) => visible === false).length') }}"></span>
            </tk:button>
        </div>
    @endif

    {{-- Focusable and named only while it scrolls; no x-data of its own inside table(), or $root would change. --}}
    <div
        @if ($tableData === []) x-data @endif
        wire:ignore.self
        x-init="new ResizeObserver(() => {
            if ($el.scrollWidth > $el.clientWidth) {
                $el.tabIndex = 0
                $el.setAttribute('role', 'region')
                $el.setAttribute('aria-label', {{ Js::from($attributes->plainText('aria-label', 'Table')) }})
            } else {
                $el.removeAttribute('tabindex')
                $el.removeAttribute('role')
                $el.removeAttribute('aria-label')
            }
        }).observe($el.firstElementChild)"
        {{ $attributes->prefixed('area:')->classes('overflow-x-auto') }}
    >
        <table
            {{
                $attributes
                    ->whereDoesntStartWith([
                        'container:', 'area:', 'hidden-columns:', 'show-columns:',
                        'toolbar:', 'bulk-actions:', 'selection-limit:', 'selection-count:', 'select-all-results:', 'clear-selection:',
                        'columns:', 'select-all:', 'column:', 'column-',
                        'rows:', 'row:', 'row-', 'cell:', 'cell-',
                        'no-records:', 'footer:',
                        'pagination:',
                    ])
                    ->merge($tableAttributes, escape: false)
                    ->classes(
                        '
                            relative
                            [:where(&)]:min-w-full
                            divide-y divide-zinc-800/10 dark:divide-white/20
                            whitespace-nowrap
                        ',
                        TALLKit::neutralText(variant: 'strong'),
                        $stackClass,
                    )
            }}
        >
            {{ $slot }}

            @if (! $slotHas('thead') && $cols->isNotEmpty())
                @if ($resizable)
                    <tk:table.colgroup>
                        @if ($hasRowExpanded)
                            <tk:table.col fixed="expand" />
                        @endif

                        @if ($hasRowSelection)
                            <tk:table.col fixed="select" />
                        @endif

                        @foreach ($cols as $key => $col)
                            <tk:table.col
                                :name="$key"
                                :hidden="data_get($col, 'hidden')"
                            />
                        @endforeach
                    </tk:table.colgroup>
                @endif

                <tk:table.columns :attributes="$attributes->prefixed('columns:')">
                    @if ($hasRowExpanded)
                        <tk:table.column.expanded />
                    @endif

                    @if ($hasRowSelection)
                        <tk:table.column.select-all :attributes="$attributes->prefixed('select-all:')">
                            @if (TALLKit::isSlot(slot: $selectAll))
                                {{ $selectAll }}
                            @elseif ($selectAll === false)
                                &nbsp;
                            @endif
                        </tk:table.column.select-all>
                    @endif

                    @foreach ($cols as $key => $col)
                        <tk:table.column
                            :attributes="TALLKit::attributesMerge(
                                $attributes->prefixed('column:'),
                                TALLKit::attributesFromItem(Arr::except($col, ['_key', '_name', 'label', 'name', 'translate'])),
                                $attributes->prefixed('column-'.$key.':'),
                            )
                            ->merge([TALLKit::dataKey('column-key') => $key, ...$treeKey && $loop->first ? ['toggleable' => false] : []])
                            ->classes(['w-0' => $key === 'actions'])
                        "
                            :label="data_get($col, 'label')"
                            :name="data_get($col, 'name')"
                        >
                            @php
                                $headerRenderer = ${'col_'.$key} ?? ${Str::camel('col_'.$key)} ?? null;

                                if ($headerRenderer instanceof \Closure) {
                                    $headerParams = collect((new \ReflectionFunction($headerRenderer))->getParameters())
                                        ->mapWithKeys(fn ($parameter) => [$parameter->getName() => $parameter->isVariadic()])
                                        ->all();

                                    $headerArguments = ['col' => $col, 'key' => $key, 'name' => data_get($col, 'name', $key), 'cols' => $cols, 'rows' => $rows];
                                }
                            @endphp
                            @if ($headerRenderer instanceof \Closure)
                                {{ $headerRenderer(...(in_array(true, $headerParams, true) ? $headerArguments : array_intersect_key($headerArguments, $headerParams))) }}
                            @elseif ($headerRenderer !== null)
                                {{ $headerRenderer }}
                            @endif
                        </tk:table.column>
                    @endforeach
                </tk:table.columns>
            @endif

            @if (! $slotHas('tbody') && ($cols->isNotEmpty() || $rows?->isEmpty()))
                @php
                    $cellShells = [];
                    $cellParams = [];
                    $emptyCells = [];
                    $expandedCell = null;
                    $selectionCell = null;
                    $expandedRowShell = null;
                    $treeToggle = null;
                    $treeRows = null;
                    $boolCells = [];
                    $rowAttributes = $attributes->prefixed('row:');

                    if ($treeKey && $rows !== null) {
                        // Each row followed by its children, depth first; a child's parent is the key its row gets.
                        $treeRows = [];
                        $flatten = function ($items, int $level, $parent) use (&$flatten, &$treeRows, $treeKey, $rowKey) {
                            foreach ($items as $item) {
                                $children = collect(data_get($item, $treeKey));
                                $key = data_get($item, $rowKey ?? 'id', count($treeRows));
                                $treeRows[] = ['row' => $item, 'level' => $level, 'parent' => $parent, 'children' => $children->isNotEmpty()];
                                $flatten($children, $level + 1, $key);
                            }
                        };
                        $flatten(collect($rows), 0, null);
                    }
                @endphp
                <tk:table.rows :attributes="$attributes->prefixed('rows:')">
                    @forelse ($treeRows ?? $rows ?? [] as $index => $row)
                        @php
                            $treeRow = $treeRows !== null ? $row : null;
                            $row = $treeRow['row'] ?? $row;
                        @endphp
                        <tk:table.row
                            data-id="{{ data_get($row, $rowKey ?? 'id', $index) }}"
                            :attributes="$rowAttributes->wireKey(data_get($row, $rowKey ?? 'id', $index))
                                ->merge($treeRow && $treeRow['level'] > 0 ? [TALLKit::dataKey('tree-parent') => $treeRow['parent'], 'hidden' => true] : [])"
                            :data-state="$hasRowSelection ? 'unchecked' : null"
                            :data-expanded="$hasRowExpanded ? 'close' : null"
                        >
                            @if ($hasRowExpanded)
                                @if ($expandedCell === null)
                                    @php
                                        ob_start();
                                    @endphp
                                    <tk:table.cell.expanded :attributes="$attributes->prefixed('cell-expanded:')">
                                        {{ $cellExpanded ?? '' }}
                                    </tk:table.cell.expanded>
                                    @php
                                        $expandedCell = ob_get_clean();
                                    @endphp
                                @endif
                                {!! $expandedCell !!}
                            @endif

                            @if ($hasRowSelection)
                                {{-- Rendered once; each row only gets a new checkbox id. --}}
                                @if ($selectionCell === null)
                                    @php
                                        ob_start();
                                    @endphp
                                    <tk:table.cell.selection :attributes="$attributes->prefixed('cell-selection:')">
                                        @if (TALLKit::isSlot(slot: $rowSelection))
                                            {{ $rowSelection }}
                                        @endif
                                    </tk:table.cell.selection>
                                    @php
                                        $selectionCell = ob_get_clean();
                                        $selectionId = preg_match('/<input[^>]*\sid="([^"]+)"/', $selectionCell, $match) ? $match[1] : null;
                                        // Split once around the id; each later row joins the parts with its own.
                                        $selectionParts = $selectionId ? preg_split('/(?<=["\s])'.preg_quote($selectionId, '/').'(?=["\s-])/', $selectionCell) : null;
                                    @endphp
                                    {!! $selectionCell !!}
                                @else
                                    {!! $selectionParts ? implode(TALLKit::stableId('field'), $selectionParts) : $selectionCell !!}
                                @endif
                            @endif

                            @foreach ($cols as $key => $col)
                                @php
                                    ob_start();
                                @endphp
                                @php
                                    // rowKey, rowSelection and rowExpanded are props: columns named key, selection or expanded take only row_<key>.
                                    $cellRenderer = ${'row_'.$key} ?? (in_array($key, ['key', 'selection', 'expanded'], true) ? null : ${Str::camel('row_'.$key)} ?? null);

                                    if ($cellRenderer instanceof \Closure) {
                                        // Only the parameters it declares: an unknown named one fails.
                                        $cellParams[$key] ??= collect((new \ReflectionFunction($cellRenderer))->getParameters())
                                            ->mapWithKeys(fn ($parameter) => [$parameter->getName() => $parameter->isVariadic()])
                                            ->all();

                                        $cellArguments = [
                                            'row' => $row,
                                            'key' => $key,
                                            'value' => fn () => TALLKit::tableCellValue(row: $row, key: $key, col: $col),
                                            'col' => $col,
                                            'cols' => $cols,
                                            'rows' => $rows,
                                            'index' => $index,
                                        ];
                                    }
                                @endphp
                                @if ($cellRenderer instanceof \Closure)
                                    {{ $cellRenderer(...(in_array(true, $cellParams[$key], true) ? $cellArguments : array_intersect_key($cellArguments, $cellParams[$key]))) }}
                                @elseif ($cellRenderer !== null)
                                    {{ $cellRenderer }}
                                @elseif ($key == 'row_index')
                                    {{ $index + 1 }}
                                @else
                                    @php
                                        $cellValue = TALLKit::tableCellValue(row: $row, key: $key, col: $col);
                                    @endphp

                                    @if (is_bool($cellValue) && isset($boolCells[(int) $cellValue]))
                                        {!! $boolCells[(int) $cellValue] !!}
                                    @elseif (is_bool($cellValue))
                                        @php
                                            ob_start();
                                        @endphp
                                        <span class="sr-only">{{ $cellValue === true ? __('Yes') : __('No') }}</span>
                                        <tk:icon :icon="$cellValue === true ? 'mdi:check' : 'mdi:close'" />
                                        @php
                                            $boolCells[(int) $cellValue] = ob_get_clean();
                                        @endphp
                                        {!! $boolCells[(int) $cellValue] !!}
                                    @else
                                        {!! $cellValue !!}
                                    @endif
                                @endif
                                @php
                                    $cellContent = ob_get_clean();
                                @endphp

                                @if ($treeRow && $loop->first)
                                    @if ($treeToggle === null && $treeRow['children'])
                                        @php
                                            ob_start();
                                        @endphp
                                        <tk:button
                                            :attributes="$attributes->prefixed('tree-button:')"
                                            aria-label="Child rows"
                                            data-role="row-tree"
                                            aria-expanded="false"
                                            icon="mdi:chevron-right"
                                            icon:class="transition-transform rtl:-scale-x-100 [[aria-expanded=true]>&]:rotate-90 rtl:[[aria-expanded=true]>&]:-rotate-90"
                                            size="xs"
                                            variant="subtle"
                                        />
                                        @php
                                            $treeToggle = ob_get_clean();
                                        @endphp
                                    @endif
                                    @php
                                        $cellContent = ($treeRow['level'] ? '<span class="shrink-0" style="width: '.($treeRow['level'] * 1.5).'rem"></span>' : '')
                                            .($treeRow['children'] ? $treeToggle : '<span class="w-6 shrink-0"></span>')
                                            .$cellContent;
                                    @endphp
                                @endif

                                @if (trim($cellContent) === '' && isset($emptyCells[$key]))
                                    {!! $emptyCells[$key] !!}
                                @elseif (trim($cellContent) === '')
                                    @php
                                        ob_start();
                                    @endphp
                                    <tk:table.cell
                                        :attributes="TALLKit::attributesMerge(
                                            $attributes->prefixed('cell:'),
                                            ['align' => data_get($col, 'align', $key === 'actions' ? 'center' : null), 'sticky' => data_get($col, 'sticky'), 'hidden' => data_get($col, 'hidden'), ...$stackCell($key, $col, $loop->first)],
                                            $attributes->prefixed('cell-'.$key.':'),
                                        )
                                        ->merge(['column' => $key])
                                    "
                                    />
                                    @php
                                        $emptyCells[$key] = ob_get_clean();
                                    @endphp
                                    {!! $emptyCells[$key] !!}
                                @elseif (isset($cellShells[$key]))
                                    {!! $cellShells[$key][0].$cellContent.$cellShells[$key][1] !!}
                                @else
                                    @php
                                        ob_start();
                                    @endphp
                                    <tk:table.cell
                                        :attributes="TALLKit::attributesMerge(
                                            $attributes->prefixed('cell:'),
                                            ['align' => data_get($col, 'align', $key === 'actions' ? 'center' : null), 'sticky' => data_get($col, 'sticky'), 'hidden' => data_get($col, 'hidden'), ...$stackCell($key, $col, $loop->first)],
                                            $attributes->prefixed('cell-'.$key.':'),
                                        )
                                        ->merge(['column' => $key])
                                    "
                                    >
                                        __tallkit_cell_content__</tk:table.cell>
                                    @php
                                        $cellShells[$key] = explode('__tallkit_cell_content__', ob_get_clean(), 2);
                                    @endphp
                                    {!! $cellShells[$key][0].$cellContent.$cellShells[$key][1] !!}
                                @endif
                            @endforeach
                        </tk:table.row>

                        @if ($hasRowExpanded)
                            @if ($expandedRowShell === null)
                                @php
                                    ob_start();
                                @endphp
                                <tk:table.row.expanded
                                    :attributes="$attributes->prefixed('row-expanded:')"
                                    :x-bind:colspan="$resizable ? 'columnColspan()' : null"
                                    :colspan="$colspan"
                                >
                                    __tallkit_row_expanded__</tk:table.row.expanded>
                                @php
                                    $expandedRowShell = explode('__tallkit_row_expanded__', ob_get_clean(), 2);
                                    $expandedContent = $expanded ?? $rowExpanded;
                                @endphp
                            @endif
                            @php
                                ob_start();
                            @endphp
                            @if ($expandedContent instanceof \Closure)
                                {{ $expandedContent($row, $cols, $rows) }}
                            @elseif ($expandedContent !== null)
                                {{ $expandedContent }}
                            @endif
                            {!! $expandedRowShell[0].ob_get_clean().$expandedRowShell[1] !!}
                        @endif
                    @empty
                        <tk:table.row.no-records
                            :attributes="$attributes->prefixed('no-records:')->merge($toolbarSearch !== null ? ['empty:search' => $toolbarSearch] : [])"
                            :x-bind:colspan="$resizable ? 'columnColspan()' : null"
                            :colspan="$colspan"
                        >
                            {{ $noRecords }}
                        </tk:table.row.no-records>
                    @endforelse
                </tk:table.rows>
            @endif

            @if (! $slotHas('tfoot') && (is_array($footer) || $footer instanceof \Illuminate\Support\Collection))
                <tk:table.footer :attributes="$attributes->prefixed('footer:')">
                    @if ($hasRowExpanded)
                        <tk:table.cell />
                    @endif

                    @if ($hasRowSelection)
                        <tk:table.cell />
                    @endif

                    @foreach ($cols as $key => $col)
                        <tk:table.cell
                            :attributes="TALLKit::attributesMerge(
                                $attributes->prefixed('cell:'),
                                ['align' => data_get($col, 'align', $key === 'actions' ? 'center' : null), 'sticky' => data_get($col, 'sticky'), 'hidden' => data_get($col, 'hidden'), ...collect($footer)->has($key) ? $stackCell($key, $col, $loop->first) : []],
                                $attributes->prefixed('cell-'.$key.':'),
                            )
                            ->merge(['column' => $key])
                        "
                        >
                            {{ collect($footer)->get($key) }}
                        </tk:table.cell>
                    @endforeach
                </tk:table.footer>
            @elseif (! $slotHas('tfoot') && isset($footer))
                <tk:table.footer
                    :attributes="$attributes->prefixed('footer:')"
                    :cell:colspan="$colspan"
                >
                    {{ $footer }}
                </tk:table.footer>
            @endif
        </table>
    </div>

    @if ($pagination !== false && $rows !== null)
        <tk:pagination
            :attributes="$attributes->prefixed('pagination:')"
            :paginator="$rows"
        />
    @endif
</div>
