<?php

namespace TALLKit\Concerns;

use BackedEnum;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Enumerable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Stringable;
use UnitEnum;

trait InteractsWithTable
{
    /**
     * Whether a value of tk:table's stack shows the rows as cards: true at every width, or below a breakpoint.
     * The table and its parts read it, so a value it doesn't take stacks none of them.
     */
    public function tableStacked(mixed $stack): bool
    {
        return in_array($stack, [true, 'sm', 'md', 'lg', 'xl', '2xl'], true);
    }

    /**
     * Internal: the data and Alpine attributes of a column's header and cells: its key, hidden (also for the table's
     * script), the binding that hides a toggleable column, and the pinned state and inset of a sticky or pinnable one.
     * An empty bag for a column without a name.
     */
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

    /**
     * Internal: [$by, $direction] of the current query string's sortBy and sortDirection: $by null when unset, the
     * direction desc or else asc.
     *
     * @return array{0: ?string, 1: 'asc'|'desc'}
     */
    public function tableSortState(): array
    {
        $query = $this->currentQuery();
        $by = $query['sortBy'] ?? null;

        return [is_string($by) && $by !== '' ? $by : null, ($query['sortDirection'] ?? null) === 'desc' ? 'desc' : 'asc'];
    }

    /**
     * Internal: the current URL sorted by $column in $direction, its other query parameters kept and the page dropped
     * so the sort starts on the first page.
     */
    public function tableSortHref(string $column, string $direction): string
    {
        $query = array_merge($this->currentQuery(), ['sortBy' => $column, 'sortDirection' => $direction]);

        unset($query['page']);

        return url($this->currentPath()).'?'.Arr::query($query);
    }

    /**
     * The search box of tk:table.toolbar for the query parameter (or Livewire property) $name: its current value,
     * the Livewire property it binds (inside a component that has a public $name it can write), and otherwise the
     * other query parameters its GET form carries along as hidden fields, the page left out so a search starts on
     * the first one, and the URL it is sent to.
     *
     * @return array{value: string, model: ?string, fields: array<string, string>, action: ?string}
     */
    public function tableSearch(string $name = 'search'): array
    {
        if ($this->inLivewire() && $this->isLivewirePropertyBindable($name)) {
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

    /**
     * The current page without its search and filters: only the sort and the page size are kept from the query
     * string. The link of tk:table.toolbar's clear button, which a reload makes work in a Livewire page too.
     */
    public function tableClearHref(): string
    {
        $query = Arr::only($this->currentQuery(), ['sortBy', 'sortDirection', 'perPage']);

        return url($this->currentPath()).($query === [] ? '' : '?'.Arr::query($query));
    }

    /**
     * Orders an Eloquent query by the query string's sortBy and sortDirection, for rows sorted before paginating:
     * TALLKit::applyTableSort(Order::query(), $cols)->paginate(). Only a sortable column of $cols (or, with no columns,
     * a default one) is used, never a related or hidden attribute; else the query comes back unchanged.
     */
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

    /**
     * Internal: tk:table's cols normalized, keyed by snake_case name: each with _key, _name, sortable (never for a
     * related customer.name) and name, plus the label or the array given. Columns set to null or false are dropped;
     * without $idColumn the id column goes, and with $mapRelationsColumn a customer_id key becomes customer (the first
     * one wins).
     */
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

    /**
     * Internal: the columns a table shows without cols: a model's visible attributes, else its key, fillable and
     * timestamps, else its attributes or the table's columns (read once per request); an array's keys. Columns named
     * like passwords, tokens, secrets, keys or 2FA codes are always left out.
     */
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

    /**
     * Internal: a cell's content: the row's {$key}_formatted when it has one, else the column's value. Null, booleans
     * and numbers come back as they are for the view to show; anything else as escaped HTML (a model by its name, title
     * or key, a date in the locale, an enum by its label, a list one item per line). A string is translated only with
     * the column's translate, and then trusted as the developer's HTML.
     */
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

    /**
     * Internal: a new instance of a model class, given by class name or by a short name looked up in the app's Models
     * namespace ("user" => App\Models\User); null for a class that is not a model or can't be built.
     */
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
