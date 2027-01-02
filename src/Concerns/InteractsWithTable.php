<?php

namespace TALLKit\Concerns;

use BackedEnum;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Enumerable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Form;
use Stringable;
use UnitEnum;

trait InteractsWithTable
{
    public function tableStacked(mixed $stack): bool
    {
        return in_array($stack, [true, 'sm', 'md', 'lg', 'xl', '2xl'], true);
    }

    public function tableColumnAttributes(
        ?string $name,
        bool $toggleable = false,
        bool $hidden = false,
        bool|string|null $sticky = null,
        bool $pinnable = false,
    ): ComponentAttributeBag {
        if ($name === null || $name === '') {
            return $this->attributesMerge();
        }

        $attributes = [$this->dataKey('column-key') => e($name)];

        if ($hidden) {
            $attributes['hidden'] = true;
            $attributes[$this->dataKey('column-hidden')] = true;
        }

        if ($toggleable) {
            $attributes['x-bind:hidden'] = 'isColumnHidden('.Js::from($name).')';
        }

        if ($sticky === 'left') {
            $attributes[$this->dataKey('column-sticky')] = 'left';
            $attributes[$this->dataKey('column-pinned')] = true;
        }

        if ($pinnable) {
            $attributes['x-bind:'.$this->dataKey('column-pinned')] = 'isColumnPinned('.Js::from($name).')';
        }

        if ($sticky === 'left' || $pinnable) {
            $attributes['style'] = 'inset-inline-start: var('.$this->tableColumnVar('left', $name).', 0px)';
        }

        return $this->attributesMerge($attributes);
    }

    /** @return array{0: ?string, 1: 'asc'|'desc'} */
    public function tableSortState(): array
    {
        $query = $this->tableSortsLivewire()
            ? ['sortBy' => data_get($this->livewireComponent(), 'sortBy'), 'sortDirection' => data_get($this->livewireComponent(), 'sortDirection')]
            : $this->currentQuery();
        $by = $query['sortBy'] ?? null;

        return [is_string($by) && $by !== '' ? $by : null, ($query['sortDirection'] ?? null) === 'desc' ? 'desc' : 'asc'];
    }

    // A component with sortBy and sortDirection sorts by setting them, as the page links call setPage(): a link would
    // load the whole page again (scroll, focus and the other components' state lost).
    public function tableSortAction(string $column, string $direction): ?string
    {
        if (! $this->tableSortsLivewire()) {
            return null;
        }

        $pageNames = $this->state('table-page-names')['stack'] ?? [];
        $pageName = $pageNames === [] ? null : $pageNames[array_key_last($pageNames)];
        $reset = method_exists($this->livewireComponent(), 'resetPage')
            ? '; resetPage('.($pageName !== null && $pageName !== 'page' ? Js::from($pageName) : '').')'
            : '; $commit()';

        return '$set(\'sortBy\', '.Js::from($column).', false); $set(\'sortDirection\', '.Js::from($direction).', false)'.$reset;
    }

    // The columns of a table read its paginator's page name, which a sort sends back to the first page.
    public function pushTablePageName(mixed $rows): void
    {
        $state = $this->state('table-page-names');
        $state['stack'] = [...$state['stack'] ?? [], $rows instanceof Paginator && method_exists($rows, 'getPageName') ? $rows->getPageName() : null];
    }

    public function popTablePageName(): void
    {
        $state = $this->state('table-page-names');
        $state['stack'] = array_slice($state['stack'] ?? [], 0, -1);
    }

    protected function tableSortsLivewire(): bool
    {
        return $this->isRenderingLivewire()
            && $this->isLivewirePropertyBindable('sortBy')
            && $this->isLivewirePropertyBindable('sortDirection');
    }

    public function tableSortHref(string $column, string $direction): string
    {
        $query = array_merge($this->currentQuery(), ['sortBy' => $column, 'sortDirection' => $direction]);

        unset($query['page']);

        return url($this->currentPath()).'?'.Arr::query($query);
    }

    /** @return array{value: string, model: ?string, fields: array<string, string>, action: ?string} */
    public function tableSearch(string $name = 'search'): array
    {
        if ($this->isRenderingLivewire() && $this->isLivewirePropertyBindable($name)) {
            $value = data_get($this->livewireComponent(), $name);

            return ['value' => is_scalar($value) ? (string) $value : '', 'model' => $name, 'fields' => [], 'action' => null];
        }

        $query = $this->currentQuery();
        $value = data_get($query, $name);
        $fields = [];

        foreach (explode('&', Arr::query(Arr::except($query, [$name, 'page']))) as $pair) {
            if ($pair !== '') {
                [$key, $field] = array_pad(explode('=', $pair, 2), 2, '');
                $fields[urldecode($key)] = urldecode($field);
            }
        }

        return ['value' => is_scalar($value) ? (string) $value : '', 'model' => null, 'fields' => $fields, 'action' => url($this->currentPath())];
    }

    public function tableClearHref(): string
    {
        $query = Arr::only($this->currentQuery(), ['sortBy', 'sortDirection', 'perPage']);

        return url($this->currentPath()).($query === [] ? '' : '?'.Arr::query($query));
    }

    /** @return list<array{0: string, 1: string|int|null, 2: mixed}> */
    public function tableFilterBadges(iterable $active): array
    {
        $badges = [];
        $text = fn ($label) => $label instanceof UnitEnum ? $this->valueDisplay($label)['label'] : $label;

        foreach ($active as $name => $labels) {
            if (! is_iterable($labels)) {
                $badges[] = [$name, null, $text($labels)];

                continue;
            }

            // A list of enum cases (a property holding them) gives the values itself: their value, or name.
            $labels = collect($labels);
            $cases = array_is_list($labels->all()) && $labels->isNotEmpty() && $labels->every(fn ($label) => $label instanceof UnitEnum);

            foreach ($labels as $value => $label) {
                if ($this->hasContent($label)) {
                    $badges[] = [$name, $cases ? $this->optionValue($label) : $value, $text($label)];
                }
            }
        }

        return $badges;
    }

    // With a value, only that one leaves a filter holding many (tags[]=php&tags[]=js).
    public function tableFilterRemoval(string $name, string|int|UnitEnum|null $value = null): array
    {
        if ($this->isRenderingLivewire() && $this->isLivewirePropertyBindable($name)) {
            $current = data_get($this->livewireComponent(), $name);
            // A Collection property holds many values too: $set gives it an array, which Livewire hydrates back.
            $current = $current instanceof Arrayable ? $current->toArray() : ($current instanceof \Traversable ? iterator_to_array($current) : $current);
            // A value=>label map on a single-valued property: $set(name, []) would break its type.
            if ($value === null || ! is_array($current)) {
                return ['wire:click' => '$set('.Js::from($name).', '.Js::from($this->optionValue($this->tableFilterDefault($name))).')'];
            }

            // The rest is read when clicked: a list rendered here goes stale once another badge closes (Livewire keeps
            // a kept element's first expression), and would undo a deferred wire:model change.
            $name = Js::from($name);
            $value = Js::from((string) $this->optionValue($value));

            return ['x-on:click' => '$wire.$set('.$name.', ((values) => Array.isArray(values)'
                .' ? values.filter((item) => String(item) !== '.$value.')'
                .' : Object.fromEntries(Object.entries(values ?? {}).filter(([, item]) => String(item) !== '.$value.')))'
                .'($wire.$get('.$name.')))'];
        }

        $query = Arr::except($this->currentQuery(), ['page']);
        $rest = $value === null ? [] : $this->tableFilterWithout($query[$name] ?? [], $value);
        $query = $rest === [] ? Arr::except($query, [$name]) : [...$query, $name => $rest];

        return ['href' => url($this->currentPath()).($query === [] ? '' : '?'.Arr::query($query))];
    }

    protected function tableFilterWithout(mixed $values, string|int|UnitEnum $value): array
    {
        $rest = array_filter(Arr::wrap($values), fn ($item) => (string) $this->optionValue($item) !== (string) $this->optionValue($value));

        return array_is_list(Arr::wrap($values)) ? array_values($rest) : $rest;
    }

    // The value the property is declared with, as reset() would give it back.
    protected function tableFilterDefault(string $name): mixed
    {
        $target = $this->livewireComponent();
        $segments = explode('.', $name);

        while (true) {
            $property = new \ReflectionProperty($target, array_shift($segments));
            $value = $property->isInitialized($target) ? $property->getValue($target) : null;

            if ($segments === [] || ! $value instanceof Form) {
                return data_get($property->getDefaultValue(), $segments === [] ? null : implode('.', $segments));
            }

            $target = $value;
        }
    }

    public function applyTableSort($query, $cols, bool $sortable = true): mixed
    {
        [$by, $direction] = $this->tableSortState();

        if ($by === null) {
            return $query;
        }

        $cols = $this->tableColumns($cols, sortable: $sortable, mapRelationsColumn: false);

        // Without columns, only the defaults: any column would let ?sortBy=password (or a $hidden one)
        // order the rows by it.
        $allowed = $cols === []
            ? $sortable && in_array($by, $this->tableDefaultColumns($query->getModel()), true)
            : collect($cols)->contains(fn ($col) => $col['_name'] === $by && $col['sortable'] !== false);

        return $allowed ? $query->orderBy($by, $direction) : $query;
    }

    public function tableColumns(mixed $cols, bool $sortable = false, bool $idColumn = true, bool $mapRelationsColumn = true): array
    {
        // Drops the columns turned off with null or false; an empty label ('actions' => '') still names a column.
        $cols = collect($cols)->filter(fn ($value, $key) => $value || ($value === '' && ! is_numeric($key)))->mapWithKeys(function ($value, $key) use ($sortable) {
            $labelled = ! is_array($value) && ! is_numeric($key);
            $name = data_get($value, 'name', is_array($value) || $labelled ? $key : $value);

            return [
                Str::snake(is_numeric($key) ? $name : $key) => [
                    '_key' => $key,
                    '_name' => $name,
                    // A related column (customer.name) can't be ordered by the query, even with sortable true.
                    'sortable' => Str::contains((string) $name, '.') ? false : data_get($value, 'sortable', $name !== 'actions' && $sortable),
                    'name' => Str::before((string) $name, '.'),
                ] + (is_array($value) ? $value : ($labelled ? ['label' => $value] : [])),
            ];
        });

        if (! $idColumn) {
            $cols = $cols->filter(fn ($col, $key) => mb_strtolower($key) !== 'id');
        }

        if ($mapRelationsColumn) {
            $taken = [];

            $cols = $cols->mapWithKeys(function ($col, $key) use (&$taken) {
                $key = Str::endsWith($key, '_id') ? Str::replaceLast('_id', '', $key) : $key;

                if (isset($taken[$key])) {
                    return [];
                }

                $taken[$key] = true;

                return [$key => $col];
            });
        }

        return $cols->all();
    }

    public function tableDefaultColumns(mixed $row): array
    {
        $columns = match (true) {
            $row instanceof Model && $row->getVisible() => $row->getVisible(),
            $row instanceof Model && array_diff($row->getFillable(), $row->getHidden()) => [
                $row->getKeyName(),
                ...array_diff($row->getFillable(), $row->getHidden()),
                $row->usesTimestamps() ? $row->getCreatedAtColumn() : null,
                $row->usesTimestamps() ? $row->getUpdatedAtColumn() : null,
            ],
            $row instanceof Model => array_diff(
                $row->getAttributes()
                    ? array_keys($row->getAttributes())
                    : ($this->state('table-columns')[$row->getConnectionName().'|'.$row->getTable()]
                        ??= Schema::connection($row->getConnectionName())->getColumnListing($row->getTable())),
                $row->getHidden(),
            ),
            default => collect($row)->keys()->all(),
        };

        return collect($columns)
            ->filter(fn ($column) => is_string($column) && $column !== '')
            // By word, in snake_case and camelCase: a substring would also hide "footprint" (otp) or "hotpot".
            ->reject(fn ($column) => collect([strtolower($column), Str::snake($column)])->contains(
                fn ($name) => preg_match('/(^|_)(passwords?|tokens?|secrets?|api_?keys?|private_?keys?|remember(_token)?|two_factor\w*|recovery_codes?|otps?)(_|$)/', $name),
            ))
            // Glued words (accesstoken, secretkey, passwordhash): a sensitive word at the end, or password first.
            ->reject(fn ($column) => preg_match('/(tokens?|secrets?|passwords?|(api|secret|private)keys?)$|^passwords?/', strtolower($column)))
            ->unique()
            ->values()
            ->all();
    }

    protected function tableColumnVar(string $side, string $name): string
    {
        // Same name as columnVar() in table.js, which replaces each UTF-16 unit: an astral character gives two dashes.
        return "--tallkit-column-{$side}-".preg_replace_callback(
            '/[^A-Za-z0-9_-]/u',
            fn ($match) => mb_ord($match[0]) > 0xFFFF ? '--' : '-',
            $name,
        );
    }

    public function tableCellValue($row, $key, $col): mixed
    {
        $value = data_get($row, "{$key}_formatted", fn () => data_get($row, $col['_key'] ?? $key, fn () => data_get($row, $key)));

        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        $html = function (mixed $value, bool $inList = false) use (&$html, $key, $col): string {
            return match (true) {
                $value === null => '',
                is_bool($value) => e(__($value ? 'Yes' : 'No')),
                is_int($value), is_float($value) => (string) $value,
                $value instanceof Htmlable => $value->toHtml(),
                // A translation is the developer's text (it may hold HTML); the value isn't.
                is_string($value) => is_string($translated = ($col['translate'] ?? false) ? __($value) : $value) && $translated !== $value
                    ? $translated
                    : nl2br(e($value)),
                $value instanceof Model => $html(
                    (! $value->isRelation($key) && ! (($own = data_get($value, $key)) instanceof Model || $own instanceof Enumerable) ? $own : null)
                        ?? data_get($value, 'name') ?? data_get($value, 'title') ?? data_get($value, 'text') ?? $value->getKey(),
                    $inList,
                ),
                // Before Arrayable: an Eloquent collection's toArray() turns its models into arrays.
                $value instanceof Enumerable => $html($value->all(), $inList),
                $value instanceof DateTimeInterface => e(Carbon::instance($value)->isoFormat(match (true) {
                    $value->format('Y-m-d') === '1970-01-01' && $value->format('H:i:s') !== '00:00:00' => 'LT',
                    $value->format('H:i:s') === '00:00:00' => 'L',
                    default => 'L LT',
                })),
                $value instanceof UnitEnum => $html(match (true) {
                    method_exists($value, 'label') => $value->label(),
                    $value instanceof BackedEnum => $value->value,
                    default => $value->name,
                }, $inList),
                is_object($value) && method_exists($value, 'format')
                    && (new \ReflectionMethod($value, 'format'))->getNumberOfRequiredParameters() === 0 => $html($value->format(), $inList),
                $value instanceof Arrayable => $html($value->toArray(), $inList),
                $value instanceof Stringable => $html((string) $value, $inList),
                is_array($value) && ! $inList => implode('<br />', array_map(fn ($item) => $html($item, true), $value)),
                default => e((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            };
        };

        return $html($value);
    }

    public function makeModel(string $class): ?Model
    {
        try {
            $class = class_exists($class) ? $class : app()->getNamespace().'Models\\'.Str::studly($class);

            // Only a model: any other class name is never instantiated.
            return is_subclass_of($class, Model::class) ? app($class) : null;
        } catch (BindingResolutionException|\RuntimeException) {
            return null;
        }
    }
}
