# Table

A data table from an array, a collection, a query or a model: column headers, rows, sorting by the URL, pagination, and per-column cell templates. It can add row selection with bulk actions, expandable rows, a toolbar with a search box, filters and a columns menu, and columns the user can hide, reorder, resize and pin, remembered in the browser. For full control, the table parts can also be written by hand.

```
tk:table
├── tk:table.toolbar (toolbar slot)
│   └── tk:table.columns-menu (in a tk:button.menu)
├── tk:table.columns
│   └── tk:table.column ...
├── tk:table.rows
│   ├── tk:table.row
│   │   └── tk:table.cell ...
│   └── tk:table.row.no-records
└── tk:table.footer
```

## Usage

```blade
<tk:table
    :rows="App\Models\User::query()"
    :cols="['name' => 'Name', 'email' => 'Email', 'created_at' => 'Joined']"
    sortable
/>
```

```php live
use Livewire\WithPagination;

use WithPagination;
```

A table with Name, Email and Joined headers, 15 users per page and the pagination under it. Each header is a link that sorts by its column (`?sortBy=email&sortDirection=asc`), showing the direction and setting `aria-sort`; dates are shown in the app's locale, booleans as a check or a cross, and every value is escaped (an `Htmlable` value and a `translate` column's translation are printed as HTML). Inside a Livewire component, add the `WithPagination` trait to it: the page links call its `setPage()` and change the page without a reload. Sorting works the same way when the component declares `sortBy` and `sortDirection` properties: each header is then a button that sets them (and calls `resetPage()` with `WithPagination`), so the table is redrawn in place, keeping the scroll, the focus on the header and the state of the other components. Without them, the header links use `wire:navigate.preserve-scroll`, and the focus comes back to the header once the new page is there.

### Rows from data

```blade
<tk:table
    :rows="$orders"
    :cols="['number' => 'Order', 'customer.name' => 'Customer', 'total_formatted' => 'Total', 'actions' => '']"
/>
```

```php live
public function with(): array
{
    return [
        'orders' => [
            ['id' => 1, 'number' => '#1042', 'customer' => ['name' => 'Ana Souza'], 'total' => 129.9, 'total_formatted' => 'R$ 129,90'],
            ['id' => 2, 'number' => '#1043', 'customer' => ['name' => 'Bruno Reis'], 'total' => 89.5, 'total_formatted' => 'R$ 89,50'],
            ['id' => 3, 'number' => '#1044', 'customer' => ['name' => 'Caio Lima'], 'total' => 340, 'total_formatted' => 'R$ 340,00'],
        ],
    ];
}
```

Rows can be arrays, models or a paginator. A column key reads the value with dot notation (`customer.name`); a `<key>_formatted` attribute on the row is used in place of `<key>` when it exists. A column named `actions` is narrow and centered, and a column named `row_index` shows the row's number on the page, from 1. Without `cols`, the columns come from the first row, or from the model (its visible, or fillable plus timestamps, attributes), leaving out `id` and anything that looks secret (`password`, `token`, `api_key`...).

### Custom cells

```blade
@php
    $roleCell = fn ($row) => view('users.role-badge', ['user' => $row]);
    $actionsCell = fn ($row) => view('users.actions', ['user' => $row]);
@endphp

<tk:table
    :rows="$users"
    :cols="['name' => 'Name', 'role' => 'Role', 'actions' => '']"
    :row_role="$roleCell"
    :row_actions="$actionsCell"
/>
```


`row_<key>` replaces the content of that column's cells: a closure receives any of `row`, `value` (a closure returning the value: `$value()`), `key`, `col`, `cols`, `rows` and `index` by name; any other value is printed as is. `col_<key>` does the same for a header, its closure receiving any of `col`, `key`, `name`, `cols` and `rows`. Both can be written as `row_name`/`col_name` attributes or as `<x-slot:col_name>` slots.

### Cell templates in Blade

```blade
<tk:table
    :rows="$users"
    :cols="['name' => 'Name', 'email' => 'Email']"
>
    @scope('row_name', $row)
        <a href="{{ url('users/'.$row->id) }}">{{ $row->name }}</a>
    @endscope
</tk:table>
```

```php live
use App\Models\User;

public function with(): array
{
    return ['users' => User::query()->limit(5)->get()];
}
```

`@scope('row_<key>', $row)` … `@endscope` writes the closure as Blade: its parameters are named as in `row_<key>` (`$row`, `$value`, `$index`...), and `$errors` is available inside it; other outer variables go in a third argument, `@scope('row_name', ($row), ($team))`. The name links to the user's page; the other columns render as usual.

### Selection and expandable rows

```blade
<tk:table
    :rows="$users"
    :cols="['name' => 'Name', 'email' => 'Email']"
    row-selection
    x-effect="$wire.selected = selectedIds"
    :row-expanded="fn ($user) => view('users.details', ['user' => $user])"
/>
```

```php
public array $selected = [];
```

A checkbox column with a "select all" box in the header, and a chevron column that opens a full-width row of details under each row. `selectedIds` holds the `id` (or `row-key`) of the checked rows, across pages; the `x-effect` keeps `$selected` in sync with it, e.g. `['1', '3']`.

### Totals and nested rows

```blade
<tk:table
    :rows="$goals"
    :cols="['name' => 'Goal', 'target' => ['label' => 'Target', 'align' => 'right']]"
    :footer="['name' => 'Total', 'target' => $goals->sum('target')]"
    tree
/>
```

```php live
public function with(): array
{
    return [
        'goals' => collect([
            ['id' => 1, 'name' => 'Training', 'target' => 120, 'children' => [
                ['id' => 2, 'name' => 'Workshops', 'target' => 80, 'children' => [['id' => 3, 'name' => 'Online', 'target' => 30]]],
                ['id' => 4, 'name' => 'Mentoring', 'target' => 40],
            ]],
            ['id' => 5, 'name' => 'Events', 'target' => 60, 'children' => [['id' => 6, 'name' => 'Fairs', 'target' => 60]]],
        ]),
    ];
}
```

Each goal with a chevron before its name when it has `children`: the chevron shows its child rows under it, indented, and hides them again with their own children. The footer puts "Total" under Goal and the sum under Target, right aligned like the column, and follows the columns the user hides or moves.

### Columns the user controls

```blade
<tk:table
    :rows="$users"
    toggleable
    draggable
    resizable
    pinnable
    persist="users"
/>
```

```php live
use App\Models\User;

public function with(): array
{
    return ['users' => User::query()->limit(5)->get()];
}
```

Each header gets a button to pin the column to the left, a grip to drag it to another place, an edge to resize it and a button to hide it. A "Show 2 hidden columns" button appears while any is hidden. With `persist`, the choices are kept in the browser under that key.

### A column that is always shown

```blade
<tk:table
    :rows="$orders"
    :cols="['number' => ['label' => 'Order', 'toggleable' => false], 'customer.name' => 'Customer', 'status' => 'Status', 'total' => 'Total']"
    toggleable
    x-on:column-toggled="$wire.columnToggled($event.detail.name, $event.detail.visible)"
/>
```

```php live
public array $hiddenColumns = [];

public function with(): array
{
    return [
        'orders' => [
            ['id' => 1, 'number' => '#1042', 'customer' => ['name' => 'Ana Souza'], 'status' => 'paid', 'total' => 129.9],
            ['id' => 2, 'number' => '#1043', 'customer' => ['name' => 'Bruno Reis'], 'status' => 'pending', 'total' => 89.5],
            ['id' => 3, 'number' => '#1044', 'customer' => ['name' => 'Caio Lima'], 'status' => 'overdue', 'total' => 340],
        ],
    ];
}

public function columnToggled(string $name, bool $visible): void
{
    $this->hiddenColumns = $visible
        ? array_values(array_diff($this->hiddenColumns, [$name]))
        : [...$this->hiddenColumns, $name];
}
```

Every header but Order has a button to hide its column. Each change fires `column-toggled` with the column's `name` and whether it is `visible`: hiding Status calls `columnToggled('status', false)`. Without `persist`, the choices last until the page is reloaded.

### Toolbar: search, filters and a columns menu

```blade
<tk:table
    :rows="$people"
    :cols="['name' => 'Name', 'role' => 'Role', 'city' => 'City']"
    toggleable
>
    <x-slot:toolbar>
        <tk:table.toolbar
            searchable
            :active="['role' => $role]"
            clear-action="clearPeopleFilters"
        >
            <x-slot:filters>
                <tk:select
                    wire:model.live="role"
                    label="Role"
                    placeholder="Any role"
                    :options="['Admin' => 'Admin', 'Editor' => 'Editor', 'Viewer' => 'Viewer']"
                />
            </x-slot:filters>

            <x-slot:actions>
                <tk:button.menu
                    icon="mdi:view-column-outline"
                    tooltip="Columns"
                >
                    <tk:table.columns-menu :label="false" />
                </tk:button.menu>
            </x-slot:actions>
        </tk:table.toolbar>
    </x-slot:toolbar>
</tk:table>
```

```php live
public string $search = '';

public string $role = '';

public function clearPeopleFilters(): void
{
    $this->reset('search', 'role');
}

public function with(): array
{
    $people = collect([
        ['id' => 1, 'name' => 'Ana Souza', 'role' => 'Admin', 'city' => 'Recife'],
        ['id' => 2, 'name' => 'Bruno Reis', 'role' => 'Editor', 'city' => 'Natal'],
        ['id' => 3, 'name' => 'Caio Lima', 'role' => 'Viewer', 'city' => 'Recife'],
        ['id' => 4, 'name' => 'Dora Melo', 'role' => 'Editor', 'city' => 'Olinda'],
    ]);

    return [
        'people' => $people
            ->filter(fn ($person) => $this->search === '' || str_contains(mb_strtolower($person['name']), mb_strtolower($this->search)))
            ->filter(fn ($person) => $this->role === '' || $person['role'] === $this->role)
            ->values(),
    ];
}
```

A bar above the table: a search box on the start side, and a "Filters" button, a clear button and the columns menu on the end side. The search box is bound to `$search` (`wire:model.live`, 300 ms debounce); typing "re" leaves Bruno Reis. The Filters button shows the panel with the role select under the bar, and reads "Filters (1)" while a role is picked; `active` lists the filters that are on, by property, with the text of their badge, so picking Admin also shows an "Admin" badge under the bar, whose close button gives `$role` back its declared value (`''`, with `$set('role', '')`). Filters left empty (`''` or `null`) are not counted. The clear button calls `clearPeopleFilters()` and is shown only while a filter is on or the search has text. When the search finds nothing, the table's empty state says so ("No results for “zz”") with a "Clear search" button that empties `$search`: the [`search`](empty.md#no-search-results) of `tk:empty`, which `no-records:empty:search` can point elsewhere. The columns menu lists a checkbox per column the user can hide, in their current order, and "Reset columns" brings back the default visibility, order, widths and pins. On a narrow screen the search box takes the whole first line and the buttons wrap under it.

The table does not filter the rows: the search and the filters are the app's state, and the app applies them (here the `with()` above; with a query, `->where('name', 'like', "%{$this->search}%")`). Outside Livewire, `searchable` is a `GET` form that keeps the other query parameters (the sort, the filters) and drops `page`, a `clearable` without a method is a link to the page with only `sortBy`, `sortDirection` and `perPage` left in its query string, and each badge of `active` closes through a link to the page without its query parameter (`:active="['status' => request('status')]"` drops `status`, and `page`).

### Toolbar: a filter with many values

```blade
<tk:table
    :rows="$developers"
    :cols="['name' => 'Name', 'languages' => 'Languages']"
>
    <x-slot:toolbar>
        <tk:table.toolbar :active="['languages' => collect($languages)->mapWithKeys(fn ($language) => [$language => $languageNames[$language]])]">
            <x-slot:filters>
                <tk:checkbox.group
                    wire:model.live="languages"
                    label="Languages"
                    :options="$languageNames"
                />
            </x-slot:filters>
        </tk:table.toolbar>
    </x-slot:toolbar>
</tk:table>
```

```php live
public array $languages = ['php', 'js'];

public array $languageNames = ['php' => 'PHP', 'js' => 'JavaScript', 'go' => 'Go'];

public function with(): array
{
    $developers = collect([
        ['id' => 1, 'name' => 'Ana Souza', 'languages' => ['php', 'js']],
        ['id' => 2, 'name' => 'Bruno Reis', 'languages' => ['go']],
        ['id' => 3, 'name' => 'Caio Lima', 'languages' => ['js']],
    ]);

    return [
        'developers' => $developers
            ->filter(fn ($developer) => $this->languages === [] || array_intersect($developer['languages'], $this->languages) !== [])
            ->map(fn ($developer) => [...$developer, 'languages' => implode(', ', $developer['languages'])])
            ->values(),
    ];
}
```

For a filter that holds several values, give `active` a map of each value to the text of its badge: here "PHP" and "JavaScript" badges, each closing only its own value: PHP sets `$languages` to what it holds without `'php'` when clicked, so a value just unchecked in a deferred `wire:model` stays unchecked. The filter still counts once in "Filters (1)". Outside Livewire, the badge links to the page without that one value in the query string (`?languages[]=php&languages[]=js` becomes `?languages[]=js`). When the values are their own texts, `array_combine($tags, $tags)` makes the map. On a property that holds a single value (`public string $status = 'open'`), a map's badge sets it back to its declared value, as a plain text does.

### Bulk actions

```blade
<tk:table
    :rows="$invoices"
    :cols="['number' => 'Invoice', 'customer' => 'Customer', 'total' => 'Total']"
    :total="120"
    :max-selection="500"
    x-on:selection-changed="$wire.selectionCount = $event.detail.all ? 120 : $event.detail.ids.length"
>
    <x-slot:bulk-actions>
        <tk:button
            size="sm"
            icon="mdi:archive-outline"
            x-on:click="$wire.archiveInvoices(selectedIds, selectionAll)"
        >
            Archive
        </tk:button>
    </x-slot:bulk-actions>
</tk:table>
```

```php live
public int $selectionCount = 0;

public array $archivedInvoices = [];

public function with(): array
{
    return [
        'invoices' => [
            ['id' => 1, 'number' => '#1042', 'customer' => 'Ana Souza', 'total' => 'R$ 129,90'],
            ['id' => 2, 'number' => '#1043', 'customer' => 'Bruno Reis', 'total' => 'R$ 89,50'],
            ['id' => 3, 'number' => '#1044', 'customer' => 'Caio Lima', 'total' => 'R$ 340,00'],
        ],
    ];
}

public function archiveInvoices(array $ids, bool $all): void
{
    $this->archivedInvoices = $all ? ['all'] : $ids;
}
```

The `bulk-actions` slot turns on row selection and adds a bar above the table, shown while any row is checked: "2 rows selected", a "Clear selection" button and the slot's buttons. With the whole page checked, "Select all 120 results" selects every result the table lists (`selectionAll` becomes `true` and the bar reads "All 120 results selected"); unchecking a row undoes it. `total="true"` takes the total of a `paginate()` paginator. `max-selection` caps the selection: once that many rows are checked, the other rows' checkboxes are turned off (the header checkbox checks only the rows that still fit) and the bar reads "At most 500 results can be selected at once."; when `total` is above it, that message replaces "Select all" too. Without a `bulk-actions` slot, `max-selection` still applies to `row-selection`: once the cap is reached, a line above the table shows the same message and a "Clear selection" button (announced through a visually hidden `role="status"`), so rows turned off by a selection made on another page or filter can be freed. With no room left, clicking the header checkbox unchecks the page's rows. Each change fires `selection-changed` with `{ ids, all }`.

### In a flush card

```blade
<tk:card
    title="Latest orders"
    flush
>
    <tk:table
        :rows="$latestOrders"
        :cols="['number' => 'Order', 'customer' => 'Customer', 'total' => 'Total']"
    />
</tk:card>
```

```php live
public function with(): array
{
    return [
        'latestOrders' => [
            ['id' => 1, 'number' => '#1042', 'customer' => 'Ana Souza', 'total' => 'R$ 129,90'],
            ['id' => 2, 'number' => '#1043', 'customer' => 'Bruno Reis', 'total' => 'R$ 89,50'],
        ],
    ];
}
```

The table runs edge to edge in the card's body: it drops its own border and rounded corners, the first and last cells of each row line up with the card's title (`--tallkit-card-padding`), and so do the toolbar, the pagination and the bulk actions bar.

### Looks

```blade
<tk:table
    :rows="$orders"
    :cols="['number' => 'Order', 'customer.name' => 'Customer', 'total' => 'Total']"
    border
    striped
    hover
    vertical-lines
/>

<tk:table
    :rows="$orders"
    :cols="['number' => 'Order', 'customer.name' => 'Customer', 'total' => 'Total']"
    dense
    :horizontal-lines="false"
/>
```

```php live
public function with(): array
{
    return [
        'orders' => [
            ['id' => 1, 'number' => '#1042', 'customer' => ['name' => 'Ana Souza'], 'total' => 129.9],
            ['id' => 2, 'number' => '#1043', 'customer' => ['name' => 'Bruno Reis'], 'total' => 89.5],
            ['id' => 3, 'number' => '#1044', 'customer' => ['name' => 'Caio Lima'], 'total' => 340],
        ],
    ];
}
```

The first table has an outer border, striped rows, a highlighted row under the pointer and lines between the columns. The second has less padding and no lines between the rows.

### Row numbers, alignment and actions

```blade
<tk:table
    :rows="$orders"
    :cols="['row_index' => '#', 'number' => 'Order', 'customer.name' => 'Customer', 'status' => 'Status', 'total' => ['label' => 'Total', 'align' => 'right'], 'actions' => '']"
    cell-total:class="tabular-nums"
>
    @scope('row_status', $row)
        <tk:badge :color="['paid' => 'green', 'pending' => 'amber', 'overdue' => 'red'][$row['status']]">
            {{ ucfirst($row['status']) }}
        </tk:badge>
    @endscope

    @scope('row_actions', $row)
        <tk:button
            size="xs"
            variant="ghost"
            icon="mdi:archive-outline"
            tooltip="Archive"
            wire:click="archive({{ $row['id'] }})"
        />
    @endscope
</tk:table>
```

```php live
public array $archived = [];

public function with(): array
{
    return [
        'orders' => [
            ['id' => 1, 'number' => '#1042', 'customer' => ['name' => 'Ana Souza'], 'status' => 'paid', 'total' => 129.9],
            ['id' => 2, 'number' => '#1043', 'customer' => ['name' => 'Bruno Reis'], 'status' => 'pending', 'total' => 89.5],
            ['id' => 3, 'number' => '#1044', 'customer' => ['name' => 'Caio Lima'], 'status' => 'overdue', 'total' => 340],
        ],
    ];
}

public function archive(int $id): void
{
    $this->archived[] = $id;
}
```

The `row_index` column numbers the rows from 1, Total is right aligned with even digits, the status is a colored badge, and the `actions` column is narrow and centered: its button on #1043 calls `archive(2)`.

### Sticky header and columns

```blade
<tk:table
    :rows="$users"
    :cols="['name' => ['label' => 'Name', 'sticky' => true], 'email' => ['label' => 'Email', 'class' => 'min-w-80'], 'created_at' => 'Joined']"
    :pagination="false"
    sticky
    border
    container:class="max-w-md"
    area:class="max-h-64"
/>
```

```php live
use App\Models\User;

public function with(): array
{
    return ['users' => User::query()->limit(10)->get()];
}
```

The rows scroll inside a box 16rem high while the header stays at its top, and the table scrolls sideways while the Name column stays in place.

### Cards on small screens

```blade
<tk:table
    :rows="[
        ['id' => 1, 'description' => 'Maintenance, March', 'amount' => '$1,200.00', 'due' => 'Mar 10'],
        ['id' => 2, 'description' => 'New landing page', 'amount' => '$3,400.00', 'due' => 'Apr 10'],
    ]"
    :cols="['description' => 'Charge', 'amount' => 'Amount', 'due' => 'Due']"
    :footer="['description' => 'Total', 'amount' => '$4,600.00']"
    stack="sm"
/>
```

On a wide screen it is a table. Below the `sm` breakpoint each row becomes a card: the charge as its title, then "Amount" and "Due" each beside their value, and the totals as one more card. The header turns into a bar above the cards with the headers that hold a control (the sort links, the select-all checkbox, the hide button), so sorting and selecting all still work there; the other headers, or the whole header when none has a control, are left to screen readers. Written by hand, give each `tk:table.cell` its `heading`.

### Empty state and footer

```blade
<tk:table
    :rows="[]"
    :cols="['number' => 'Order', 'customer.name' => 'Customer']"
    no-records="No orders yet"
/>

<tk:table
    :rows="$orders"
    :cols="['number' => 'Order', 'customer.name' => 'Customer', 'total' => 'Total']"
>
    <x-slot:footer>
        {{ count($orders) }} orders · R$ {{ number_format(array_sum(array_column($orders, 'total')), 2, ',', '.') }}
    </x-slot:footer>
</tk:table>
```

```php live
public function with(): array
{
    return [
        'orders' => [
            ['id' => 1, 'number' => '#1042', 'customer' => ['name' => 'Ana Souza'], 'total' => 129.9],
            ['id' => 2, 'number' => '#1043', 'customer' => ['name' => 'Bruno Reis'], 'total' => 89.5],
            ['id' => 3, 'number' => '#1044', 'customer' => ['name' => 'Caio Lima'], 'total' => 340],
        ],
    ];
}
```

A table without rows shows "No orders yet" in place of them. The `footer` slot adds a `<tfoot>` row spanning every column: "3 orders · R$ 559,40".

### Written by hand

```blade
<tk:table>
    <tk:table.columns>
        <tk:table.column
            name="customer"
            label="Customer"
        />
        <tk:table.column
            name="total"
            label="Total"
            align="end"
        />
    </tk:table.columns>

    <tk:table.rows>
        @foreach ($orders as $order)
            <tk:table.row wire:key="order-{{ $order['id'] }}">
                <tk:table.cell>
                    <tk:avatar.profile
                        :name="$order['customer']['name']"
                        :description="$order['number']"
                        size="sm"
                        color="auto"
                    />
                </tk:table.cell>
                <tk:table.cell
                    align="end"
                    class="tabular-nums"
                >
                    {{ $order['total_formatted'] }}
                </tk:table.cell>
            </tk:table.row>
        @endforeach
    </tk:table.rows>

    <tk:table.footer>Prices include taxes.</tk:table.footer>
</tk:table>
```

```php live
public function with(): array
{
    return [
        'orders' => [
            ['id' => 1, 'number' => '#1042', 'customer' => ['name' => 'Ana Souza'], 'total_formatted' => 'R$ 129,90'],
            ['id' => 2, 'number' => '#1043', 'customer' => ['name' => 'Bruno Reis'], 'total_formatted' => 'R$ 89,50'],
            ['id' => 3, 'number' => '#1044', 'customer' => ['name' => 'Caio Lima'], 'total_formatted' => 'R$ 340,00'],
        ],
    ];
}
```

Each customer with an avatar and the order number under the name, the totals aligned to the end, and a footer line.

## Props

### `tk:table`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `rows` | array \| Collection \| Paginator \| query \| model | `null` | The rows. A query or model is paginated (15 per page). |
| `resource` | string \| model | `null` | A model class, its short name (`user` for `App\Models\User`) or an instance, used as `rows`. Any other class gives no rows. |
| `cols` | array | from the rows | The columns: `key => label`, a list of keys, or `key => [props]` (`label`, `sortable`, `align`, `sticky`, `hidden`, `translate`...). A column without a label is named from its key as a field is from its name: `unit_price` is "Unit Price", `user_id` "User" and `customer.name` "Customer". Give a column that is not a database column (an accessor) `'sortable' => false`, so a query is not ordered by it, and one the user must always see `'toggleable' => false`, so it has no hide button. |
| `sortable` | bool | `false` | Makes every column but `actions` and related ones (`customer.name`) sortable through the URL (`sortBy`, `sortDirection`), and sorts a query by it. |
| `pagination` | bool | `true` | `false` hides the pagination under the table. |
| `rowSelection` | bool \| slot | `false` | Adds a checkbox column. A slot replaces the checkbox in each row; give its checkbox `data-role="row-selection"` so the table tracks it. |
| `selectAll` | bool \| slot | `true` with selection | The header checkbox. `false` leaves the header cell empty; a slot replaces it. |
| `rowKey` | string | `id` | The row attribute that identifies a row (`data-id`, `wire:key`, selection). |
| `rowExpanded` | Closure \| slot | `null` | Content of a details row under each row, opened by a chevron. A closure receives the row, the columns and the rows. Also `expanded`. |
| `noRecords` | string \| slot | `No records found` | The title of the [empty state](empty.md) shown when there are no rows. |
| `footer` | array \| slot | `null` | An array puts each value under the column of the same key, aligned like it. A slot is a `<tfoot>` row spanning every column, or the cells written in it. |
| `tree` | bool \| string | `false` | Nests rows: each row's `children` (or the key given, `tree="items"`) are rendered under it, hidden until its chevron is clicked. The key is left out of the default columns. Pagination and sorting apply to the top rows only. |
| `stack` | bool \| string | `false` | Shows each row as a card below a breakpoint: `sm`, `md`, `lg`, `xl` or `2xl`, or `true` at every width; another value leaves the table as it is. The first column is the card's title and each other column is labelled with its header; an `actions` column, with an empty label, goes unlabelled at the end. |
| `toggleable`, `draggable`, `resizable`, `pinnable` | bool | `false` | Lets the user hide, reorder, resize or pin columns. |
| `persist` | string | `null` | A key to keep the column choices in the browser. |
| `columnMinWidth`, `columnMaxMinWidth` | int | `80`, `400` | Width limits for resizing, in pixels. |
| `idColumn` | bool | `false` | Keeps the `id` column when the columns come from the rows. |
| `mapRelationsColumn` | bool | `true` | Shows `user_id` as the `user` relation. |
| `total` | int \| bool | `null` | With a `bulk-actions` slot, the number of results the table lists, for the "Select all :count results" button; `true` takes it from a `paginate()` paginator. |
| `maxSelection` | int | `null` | The most rows the user may select: past it, the unchecked rows can't be checked, and with `total` above it, "Select all :count results" gives way to a message. |
| `border`, `dense`, `striped`, `hover`, `verticalLines`, `horizontalLines`, `sticky` | bool | | Looks: an outer border, less padding, striped rows, highlighted row on hover, lines between columns, lines between rows (on by default, `false` removes them), a header that sticks to the top of the scroll area: give the area a height for it to stick while the rows scroll (`area:class="max-h-96"`). |

`row_<key>` and `col_<key>` attributes or slots render custom cells and headers.

### `tk:table.toolbar`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `searchable` | bool \| string | `false` | Adds a search box bound to `search`, or to the name given (`searchable="q"`): inside a Livewire component with that public property, by `wire:model.live` (300 ms debounce); otherwise as a `GET` form on that query parameter. |
| `active` | int \| array | `null` | How many filters are on: the button reads "Filters (2)", and the clear button is hidden at `0` while the search is empty. An array names them, `['status' => 'Paid']`, by Livewire property or query parameter (dot notation reaches `filters.status`), and shows a closable badge with each text under the bar: closing one sets the property back to its declared value (`wire:click="$set('status', null)"`) inside Livewire, or follows a link without that query parameter. A filter holding several values (an array, or a `Collection` property) takes a map of each value to its text (`['tags' => ['php' => 'PHP', 'js' => 'JavaScript']]`) and shows a badge per value, closing only that value (read from `$wire` when clicked, keys kept). A list of enum cases (`['statuses' => $statuses]`) is one: each case's value (its name without one) is the value, its `label()` (else its name) the text, as an enum given as a single filter's text. Empty texts are left out. |
| `clearable` | bool | `false` | Adds a "Clear filters" button: a link to the page with only the sort and the page size left in the query string, or a call to `clear-action`. A string other than `"true"`/`"false"` is still read as `clear-action` (deprecated). |
| `clear-action` | string | `null` | The Livewire method the clear button calls (`clear-action="resetFilters"`), in place of the link. Adds the button on its own. |
| `collapsible` | bool | `true` | With `false`, the `filters` slot sits in the bar beside the search, with no Filters button. |
| `open` | bool | `false` | Shows the filters panel when the page loads. |

### `tk:table.columns-menu`

Goes inside a [`tk:button.menu`](button.md), a [`tk:dropdown`](dropdown.md)'s [`tk:menu`](menu.md) or a `tk:menu.submenu`, placed in the table's `toolbar` or `bulk-actions` slot, since it reads the table it is in. It lists the columns of a `toggleable` table the user can hide (not those with `'toggleable' => false`) by their header, in their current order.

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| false | `Columns` | The heading of the group; `false` leaves it out, and the group is still named "Columns" (its `aria-label`, which an `aria-label` on the tag replaces). |
| `reset` | bool | `true` | `false` removes the "Reset columns" item. |

### `tk:table.column` and `tk:table.cell`

For tables written by hand. `tk:table.column`: `name`, `label` (derived from `name` when left out, as a field's: `user_id` is "User"), `sortable` (`true`, `asc`, `desc`), `sortableHref`, `sortableAction`, `align`, `sticky`, `draggable`, `resizable`, `toggleable`, `pinnable`, `hidden`, and a `handle` slot shown after the header's controls. `tk:table.cell`: `align`, `label`, `sticky`, `column`, `toggleable`, `pinnable`, `hidden`, and `heading`, the label shown beside the value while the table is stacked as cards. Both take `container:` for the box inside the `<th>` or `<td>`. `tk:table.columns`, `tk:table.rows`, `tk:table.row` and `tk:table.footer` render `<thead>`, `<tbody>`, `<tr>` and `<tfoot>`. `tk:table.row.no-records` is the row of the empty state, an [`tk:empty`](empty.md) in a cell: the slot is its title, `actions` its buttons (`<x-slot:actions>`), `colspan` goes to the cell, and the `row:` and `empty:` prefixes reach the row and the `tk:empty`.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:table` | default | Table parts written by hand (`<thead>`, `<tbody>`, `<tfoot>`), in place of the generated ones. |
| `tk:table` | `row_<key>`, `col_<key>` | A cell or header of that column. |
| `tk:table` | `rowSelection`, `selectAll`, `rowExpanded`, `noRecords`, `footer` | As the props of the same name. |
| `tk:table` | `cellExpanded` | Replaces the details button in each row; the element that opens the details needs `data-role="row-expanded"`. |
| `tk:table` | `toolbar` | Content above the table, inside the table's Alpine scope: a `tk:table.toolbar`, or anything that calls the [Alpine API](#alpine-api). |
| `tk:table` | `bulkActions` | Buttons shown in the bar above the table while rows are selected (`<x-slot:bulk-actions>`). Turns on `rowSelection`. |
| `tk:table.toolbar` | `search` | Replaces the search box (inside a `display: contents` wrapper with `data-tallkit-table-toolbar-search-slot`). |
| `tk:table.toolbar` | `filters` | The filter fields: in a panel opened by the Filters button, or in the bar with `:collapsible="false"`. |
| `tk:table.toolbar` | `actions` | Buttons at the end of the bar, after the Filters and clear buttons. |

## Events

Dispatched on the `<table>`; do not bubble.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:table` | `ready` | | The column features are set up. |
| `tk:table` | `column-toggled` | `{ name, visible }` | The user hid or showed a column. |
| `tk:table` | `selection-changed` | `{ ids, all }` | The user changed the selection: `ids` are the selected rows' ids (as `selectedIds`), `all` whether every result was selected with "Select all :count results". While `all` is `true`, `ids` only lists the rows checked on the pages seen so far, and showing another page fires nothing: the selection is still every result. |

## Customization

Classes and attributes on the tag go to the `<table>`. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:`, `area:` | `tk:table` | The outer box, and the horizontally scrollable area. |
| `columns:`, `column:`, `column-<key>:` | `tk:table` | The header row, every header, one column's header. |
| `rows:`, `row:` | `tk:table` | The `<tbody>`, every row. |
| `cell:`, `cell-<key>:` | `tk:table` | Every cell, one column's cells (`cell-total:class="text-end tabular-nums"`). |
| `select-all:`, `cell-selection:`, `cell-expanded:`, `row-expanded:` | `tk:table` | The selection and details parts; `cell-expanded:button:` reaches the details button, `select-all:checkbox:` and `cell-selection:checkbox:` the checkboxes. |
| `tree-button:` | `tk:table` | The chevron of a row with children. |
| `no-records:`, `footer:`, `pagination:` | `tk:table` | The empty row's cell, the footer, the pagination. Inside `no-records:`, `empty:` reaches the [`tk:empty`](empty.md) (`no-records:empty:icon="mdi:account-off"`). |
| `hidden-columns:`, `show-columns:` | `tk:table` | The bar and button for hidden columns. |
| `toolbar:` | `tk:table` | The box around the `toolbar` slot. |
| `bulk-actions:`, `selection-count:`, `select-all-results:`, `clear-selection:` | `tk:table` | The bulk actions bar, its "2 rows selected" text, its "Select all :count results" and "Clear selection" buttons. |
| `selection-limit:` | `tk:table` | The max-selection line shown without a `bulk-actions` slot (its button takes `clear-selection:`). |
| `search:`, `search-form:` | `tk:table.toolbar` | The search [`tk:input`](input.md) (`search:placeholder="Find a person"`), and the form or box around it. |
| `start:`, `actions:` | `tk:table.toolbar` | The start of the bar (search and inline filters) and its end (buttons). |
| `filters:`, `filters-button:`, `clear:` | `tk:table.toolbar` | The filters panel, the Filters button, the clear button (`clear:href="/people"`). |
| `active:`, `active-filter:` | `tk:table.toolbar` | The row of active filter badges, and each badge (`active-filter:color="blue"`). |
| `item:`, `reset:` | `tk:table.columns-menu` | Each column's checkbox item, the "Reset columns" item. |

```blade
<tk:table
    :rows="$orders"
    :cols="$cols"
    striped
    container:class="shadow-sm"
    column-total:align="right"
    cell-total:class="tabular-nums"
/>
```

## Alpine API

A table with selection, expandable rows, column features, a tree or a `toolbar` slot runs the `table` Alpine component on its outer box. Its slots, its cell templates and any element inside that box can read and call these members:

| Member | What it is |
|--------|------------|
| `selectedIds` | The ids (`row-key`) of the selected rows, across pages, as strings. |
| `selectionAll` | Whether every result is selected, by "Select all :count results". |
| `resetSelection()` | Clears the selection. |
| `selectAllResults(all = true)` | Selects every result while the whole page is selected; `false` goes back to the rows checked. Does nothing when every result would be more than `maxSelection` (or the `total` is unknown with a `maxSelection`). |
| `selectionFull` | Whether `maxSelection` rows are selected. |
| `columnVisibility` | Each column's visibility, `{ name: true \| false }`; writable (`x-model="columnVisibility.email"`) for the columns that can be hidden. |
| `columnOrder` | The column names in the order the user sees them (hidden ones included). |
| `isColumnHidden(name)` | Whether the user hid that column. |
| `columnColspan()` | The number of columns shown, for a cell of your own that spans the table (`x-bind:colspan="columnColspan()"`). |
| `columnReset()` | Brings back the default visibility, order, widths and pins, and forgets the stored ones. |
| `columnsMenu()` | `[{ name, label }]` of the columns the user can hide, as `tk:table.columns-menu` lists them. |

```blade
<tk:table
    :rows="$users"
    toggleable
>
    <x-slot:toolbar>
        <tk:button
            x-on:click="columnReset()"
            label="Reset columns"
        />
    </x-slot:toolbar>
</tk:table>
```

The other members of the component are internal and may change in a minor release.

## Accessibility

A native `<table>` with `<th scope="col">` headers. Sortable headers are links (buttons in a Livewire component with `sortBy` and `sortDirection`) and the sorted one has `aria-sort`; after sorting, the focus is on the header that was activated, also after a `wire:navigate` or the reload of a link outside Livewire. The selection checkboxes are named "Select row" and "Select all rows", and each row's checkbox and details button are described by the row's first data cell; "Select all rows" shows a mixed state while some rows are selected (on this page or another) and not all of this page's. The details buttons are named "Row details" and the tree chevrons "Child rows"; both have `aria-expanded` and `aria-controls` and are described by the row's first data cell. When the table is wider than its area, the area takes the focus, named by the table's `aria-label` ("Table" without one), so it scrolls with the keyboard. With `stack`, the table keeps `role="table"`, its `<thead>`, `<tbody>` and `<tfoot>` `role="rowgroup"`, its rows `role="row"`, its headers `role="columnheader"` and its cells `role="cell"`, since browsers drop the table semantics of elements no longer displayed as a table. The headers without a control are only hidden visually, so screen readers still announce each cell's header; the labels shown in the cards are drawn by the CSS with an empty alternative text, so screen readers skip them. The header controls stay visible and focusable in the bar above the cards. Boolean cells have a visually hidden "Yes" or "No" next to the icon. The pin and hide buttons are named after the column ("Pin Email column" or "Unpin Email column", with `aria-pressed`; "Hide Email column"). The resize edge is a focusable `role="separator"` named after the column too ("Resize Email column"), with the width as `aria-valuenow`. The toolbar's search box is in a `role="search"` landmark and named "Search"; the Filters button has `aria-expanded` and `aria-controls` pointing at the panel; the clear button is named "Clear filters", and each active filter's badge has a close button named "Remove" and its text ("Remove Admin"). Closing a badge moves the focus to the next badge's close button, else the previous one, else the Filters button or the search box, once the Livewire request it started has answered, however long it takes (unless the user clicked or focused something else meanwhile), after a `wire:navigate` or after the reload of the link outside Livewire (the target is kept in `sessionStorage` for that page for 10 seconds). The "Clear search" button of the empty state hands the focus to the toolbar's search box the same way, or to the first text box of a `search` slot of your own. "Clear filters" hands it to the Filters button, else the search box. In the bulk actions bar, "Select all :count results" moves the focus to "Clear selection", and "Clear selection" to the "Select all rows" checkbox (the first row's checkbox without it); the same happens when `resetSelection()` or `tallkit:table-reset` hides the bar (or the selection limit line) while it has the focus, for example after a bulk action confirmed in a `tk:modal.confirm` of the bar, once that dialog has closed. The columns menu is a group named "Columns" of `menuitemcheckbox` items that stay open while toggled. The bulk actions bar's count is announced by a visually hidden `role="status"` ("2 rows selected").

| Key | Action |
|-----|--------|
| Arrow Left / Arrow Right | On the resize edge, narrows or widens the column by 10 px (swapped in right-to-left pages). |
| Shift + Arrow Left / Arrow Right | The same by 50 px. |
| Home | Narrows the column to its minimum width. |
| Enter | Fits the column to its content, as a double click does. |

## Behavior notes

- Reordered columns slide into place in 150ms, unless the user asked for reduced motion (`prefers-reduced-motion: reduce`).
- A query is sorted only by a column listed in `cols` (or a default column), so `?sortBy=` cannot order by an attribute the table does not show. A related column (`customer.name`) is never sortable, even with `'sortable' => true`.
- Only an Eloquent query or model is sorted by the table. Rows given as a paginator, a collection or a `DB::table()` query keep their order, though the headers still link to a sort: sort the query before paginating, e.g. `TALLKit::applyTableSort(Order::query(), $cols)->paginate()`.
- The sort comes from the query string (`sortBy`, `sortDirection`). In a Livewire update it is read from the URL the page was loaded with, with the component's `#[Url]` properties applied on top: a property is left out of the links only when it is `null` or equal to its `except`. To sort from component state, declare `public ?string $sortBy` and `public string $sortDirection` (with `#[Url]` to keep the sort in the address): the headers then set them instead of linking, and the sort is read from them.
- Selection is kept across pages in `selectedIds`, and cleared with `resetSelection()`. Rows that disappear from the page (deleted, or on another page) stay selected, so after a bulk action clear it from the server with `$this->dispatch('tallkit:table-reset')`, or `$this->dispatch('tallkit:table-reset', id: 'users')` for the table written as `<tk:table id="users">`.
- With `hover`, the empty-state row (`data-role="no-records"`) is not highlighted: it is no record to click.
- A cell whose value is a model shows its `name`, `title` or `text`; a collection is shown as a list.
- A tree keeps the rows the user opened across Livewire updates. Closing a row hides all the rows under it, and their details rows; opening it again shows them as they were left. With `toggleable`, the first column, which holds the chevrons, cannot be hidden.
- With `stack`, below the breakpoint the table no longer scrolls sideways, and sticky, pinned and resized columns lose their position and width (the resize edge and the move handle are hidden, since they don't apply to cards); the selection checkbox and the details chevron sit before the card's title, and the details row opens under the card. In a `footer` array, only the columns it fills get a label.
- A template for a column named `key`, `selection` or `expanded` is written as `row_key` (not `rowKey`), since those camelCase names are the table's own props.
- The search and the filters of `tk:table.toolbar` are state the app reads (a Livewire property, the query string): the table neither searches nor filters its rows. Inside Livewire, reset the page when they change (`public function updatedSearch(): void { $this->resetPage(); }`).
- `tk:table.toolbar` can also be used on its own, outside a table, for its search, filters and buttons; only `tk:table.columns-menu` needs the table around it.
- "Select all :count results" only says that every result is wanted: the app runs the bulk action on its own query when `selectionAll` (or the event's `all`) is `true`, since `selectedIds` holds only the rows checked on the pages seen. That query must leave out the rows the table shows with a disabled checkbox (the same condition that disables them), or the bulk action reaches rows the user could not select.

## Related

- [Pagination](pagination.md): the links under the table.
- [Card](card.md): `flush` lets a table run edge to edge in it.
- [Menu](menu.md): the items around `tk:table.columns-menu`.
- [List](list.md): a simple list without columns.
