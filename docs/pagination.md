# Pagination

The page links under a list or a table: a "Showing 1 to 10 of 97 results" summary, previous, next, first and last buttons, and the page numbers with gaps. It takes a Laravel paginator, and inside a Livewire component with `WithPagination` it changes page without a reload.

```
tk:pagination
├── tk:pagination.first-page
├── tk:pagination.prev-page
├── tk:pagination.page ...
├── tk:pagination.next-page
├── tk:pagination.last-page
└── tk:pagination.per-page
```

`tk:pagination` renders the inner tags itself; they are written by hand only inside its `results` and `links` slots.

## Usage

```blade
@foreach ($users as $user)
    <p>{{ $user->name }}</p>
@endforeach

<tk:pagination :paginator="$users" />
```

```php
use Livewire\WithPagination;

public function render()
{
    return view('users', ['users' => User::query()->paginate(10)]);
}
```

A line on top, then "Showing 1 to 10 of 97 results" at the start and the links at the end: first, previous, the page numbers (on long lists, the ones around the current page plus the first and last two, with gaps between), next and last. The current page is highlighted and disabled. Inside Livewire, a click changes the page and scrolls the page to the top; outside it, the links are plain URLs.

### Choosing the page size

```blade
<tk:pagination
    :paginator="$users"
    :per-page="[10, 25, 50]"
/>
```

```php
public int $perPage = 10;

public function render()
{
    return view('users', ['users' => User::query()->paginate($this->perPage)]);
}
```

A select with 10, 25 and 50 next to the summary. Inside Livewire it is bound to `$perPage` (or to `per-page-name`); outside it, it reloads the page with `?perPage=25`. Either way a new size goes back to page 1.

### Simple and cursor paginators

```blade
<tk:pagination :paginator="$posts" />
```

With `simplePaginate()` or `cursorPaginate()` there is no total, so only the previous and next buttons are shown. When everything fits in one page, a "Total: 3 results" line is shown instead.

### A plain collection

```blade
<tk:pagination
    :paginator="$orders"
    :separator="false"
    dense
/>
```

A collection or array that is not paginated shows only its total, here without the line on top and with less padding: useful under a table that lists everything.

### Custom layout

```blade
<tk:pagination :paginator="$users">
    @scope('results', $paginator)
        <div class="flex items-center justify-between">
            <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
            <div class="flex gap-1">
                <tk:pagination.prev-page />
                <tk:pagination.next-page />
            </div>
        </div>
    @endscope
</tk:pagination>
```

`results` replaces everything under the line: here a "Page 5 of 20" text and the previous and next buttons, which read the paginator from the pagination around them. `links` replaces only the page numbers and keeps the summary and the arrows:

```blade
<tk:pagination :paginator="$users">
    @scope('links', $paginator, $elements)
        @foreach ($elements as $element)
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <tk:pagination.page :$page />
                @endforeach
            @else
                <span aria-hidden="true">{{ $element }}</span>
            @endif
        @endforeach
    @endscope
</tk:pagination>
```

Each element is an array of page numbers to URLs, or a `'...'` string for a gap. Buttons written in these slots do not move the focus or scroll to `scrollTo` when clicked, and the page numbers are not hidden in a narrow pagination: they wrap onto more lines when they don't fit.

## Props

### `tk:pagination`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `paginator` | Paginator \| Collection \| array | required | The paginator (`paginate()`, `simplePaginate()`, `cursorPaginate()`), or a collection to show the total of. |
| `perPage` | array | `null` | Page sizes to choose from in a select. |
| `perPageName` | string | `perPage` | The Livewire property, or the query string key, the page size is bound to. |
| `total` | bool | `true` | `false` hides the results summary. |
| `firstPage` | bool | `true` | `false` removes the first page button. |
| `lastPage` | bool | `true` | `false` removes the last page button. |
| `eachSide` | int | the paginator's | How many page numbers are shown on each side of the current one. Defaults to the paginator's `onEachSide` (3 unless set with `->onEachSide()`). |
| `scrollTo` | string \| false | `body` | A selector of the element scrolled into view when a pagination button is clicked inside Livewire: the closest ancestor that matches it, or else the first match on the page. `false` keeps the scroll. |
| `separator` | bool | `true` | Draws a line above the pagination. |
| `dense` | bool | `false` | Less padding, as in a dense table. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. |

`dense` is also inherited from a `tk:table` with `dense`, which renders the pagination under it.

### `tk:pagination.first-page`, `.prev-page`, `.next-page` and `.last-page`

[`tk:button`](button.md)s with an icon and a tooltip ("Previous page"...), disabled at the ends. `icon` and `tooltip` change the arrow and its text; they also take the other [element props](shared-props.md#element-props).

### `tk:pagination.page` and `tk:pagination.per-page`

A page number button (`page`), and the page size select (`options`, `name`).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:pagination` | `results` | Replaces the content inside the padded container (the line on top stays): a function receiving the paginator, for a layout of your own, written with `@scope('results', $paginator)`. |
| `tk:pagination` | `links` | Replaces the page numbers: a function receiving the paginator and the elements (page arrays and `...` gaps), written with `@scope('links', $paginator, $elements)`. |

## Customization

Classes and attributes on the tag go to the outer element. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:pagination` | The element with the padding. |
| `nav:` | `tk:pagination` | The `<nav>`. |
| `summary:`, `results:`, `total:` | `tk:pagination` | The summary area, the "Showing..." text, the short total shown in a narrow pagination. |
| `per-page:` | `tk:pagination` | The page size select. |
| `pages:` | `tk:pagination` | The group of buttons. |
| `page:`, `dots:` | `tk:pagination` | Each page number, each gap. |
| `first-page:`, `prev-page:`, `next-page:`, `last-page:` | `tk:pagination` | The arrow buttons (`prev-page:icon="mdi:arrow-left"`). |
| `separator:` | `tk:pagination` | The line on top. |

```blade
<tk:pagination
    :paginator="$users"
    size="sm"
    :each-side="1"
    page:variant="ghost"
    prev-page:label="Previous"
/>
```

## Accessibility

A `<nav>` named "Pagination navigation". The current page has `aria-current="page"`; each button has a name ("Go to page 3", "Next page"); the disabled ends have `aria-disabled`. The page size select is named "Items per page". The `<nav>` has `tabindex="-1"`: a click on a pagination button moves the focus to it, since the pressed button is disabled while the page loads, and Tab continues from there.

## Behavior notes

- The breakpoints follow the width of the pagination, not of the screen (container queries): below 56rem the page numbers and the gaps are hidden, and below 36rem the first and last buttons too, leaving the previous and next buttons and a short "Total: 97 results". The buttons stay on one line and the text wraps beside them. The pagination takes the full width of its parent (`w-full`); in a flex row, give it the width it should use (`class="flex-1"`).
- Inside Livewire the buttons are disabled while the page changes, so a second click does not skip a page.
- With a single page, only a "Total: 3 results" line is shown.
- Inside Livewire, `WithPagination` keeps the page number in the query string; the page size stays in the component unless `$perPage` has `#[Url]` (`#[Url] public int $perPage = 10;`).

## Related

- [Table](table.md): the table this usually goes under, which can render it for you.
- [Button](button.md): the buttons the links are made of.
