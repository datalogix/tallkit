# Switcher

The page title as a button that opens a searchable list of records, to jump from a record's page (a client, a project) to a sibling one without going back to the list.

```
tk:switcher
├── title (label), a button inside the page heading
└── tk:switcher.item (default slot, or items)
```

The title is a heading (`h1` by default) holding a button with a chevron. The button opens a [`tk:dropdown`](dropdown.md) panel with a [`tk:command`](command.md): a search box over the records, each a link that opens with `wire:navigate`. The record of the current page is marked with a check.

## Usage

```blade
<tk:switcher
    label="Acme Inc."
    :items="[
        ['label' => 'Acme Inc.', 'href' => '/clients/1'],
        ['label' => 'Globex', 'href' => '/clients/2'],
        ['label' => 'Initech', 'href' => '/clients/3'],
        ['label' => 'Umbrella', 'href' => '/clients/4'],
    ]"
/>
```

A large "Acme Inc." title with a chevron. Clicking it, or Enter or Space on it, opens a panel under it with the search box focused and the four clients below. Typing `glo` leaves Globex, highlighted; Enter opens `/clients/2`. Clicking an item opens its page too. The item whose `href` is the current page shows a check and `aria-current="page"`.

### Items written by hand

```blade
<tk:switcher label="Website redesign">
    <tk:switcher.item
        href="/projects/7"
        icon="mdi:web"
        current
    >
        Website redesign
    </tk:switcher.item>
    <tk:switcher.item
        href="/projects/8"
        icon="mdi:cellphone"
    >
        Mobile app
    </tk:switcher.item>
    <tk:switcher.item
        href="/projects/9"
        icon="mdi:chart-box-outline"
        badge="Archived"
        disabled
    >
        Reports
    </tk:switcher.item>
</tk:switcher>
```

`tk:switcher.item` takes the [element props](../guides/shared-props.md#element-props) (`icon`, `badge`, `suffix`...) and `href`. `current` marks it as the current record, whatever the URL; without it, the item whose `href` matches the current path is marked. A `disabled` item is listed but cannot be selected.

### Keeping the query string

A record's page often keeps state in the query string, such as the open tab. Put it in each item's `href` to land on the same tab of the next record:

```blade
<div>
    <tk:switcher
        :label="collect($clients)->firstWhere('id', $client)['name']"
        :items="collect($clients)->map(fn ($item) => [
            'label' => $item['name'],
            'href' => '/clients/'.$item['id'].'?'.http_build_query(['tab' => $tab]),
            'current' => $item['id'] === $client,
        ])->all()"
    />

    <tk:tab.group wire:model.live="tab">
        <tk:tab.tabs>
            <tk:tab
                name="invoices"
                label="Invoices"
            />
            <tk:tab
                name="notes"
                label="Notes"
            />
        </tk:tab.tabs>

        <tk:tab.panels>
            <tk:tab.panel name="invoices">Invoices of the client</tk:tab.panel>
            <tk:tab.panel name="notes">Notes on the client</tk:tab.panel>
        </tk:tab.panels>
    </tk:tab.group>
</div>
```

```php live
use Livewire\Attributes\Url;

#[Url]
public string $tab = 'invoices';

public int $client = 1;

public array $clients = [
    ['id' => 1, 'name' => 'Acme Inc.'],
    ['id' => 2, 'name' => 'Globex'],
    ['id' => 3, 'name' => 'Initech'],
];
```

Switching to "Notes" updates `$tab`, so every item's link becomes `/clients/<id>?tab=notes`. Read the query from a Livewire property with `#[Url]`, as here, rather than from `request()->query()`: after a Livewire update, the request is Livewire's, not the page's. On a page without Livewire, `request()->query()` works: `'href' => route('clients.show', [$client, ...request()->query()])`.

Finding the current record ignores the query, so `/clients/1?tab=notes` still marks the item linking to `/clients/1?tab=invoices`. Give an item `match-query` to compare the query too.

### Heading level and size

```blade
<tk:switcher
    label="Billing"
    level="2"
    size="sm"
    arrow="mdi:unfold-more-horizontal"
    :items="[
        ['label' => 'Billing', 'href' => '/settings/billing'],
        ['label' => 'Team', 'href' => '/settings/team'],
    ]"
/>
```

`level` picks the heading tag (`h2` here) and `size` scales the title and the list. `arrow` replaces the chevron; `:arrow="false"` removes it.

## Props

### `tk:switcher`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The title, translated: the record of the current page. |
| `items` | array | `null` | Items rendered after the ones in the slot, each an array of `tk:switcher.item` props (`label`, `href`, `current`, `icon`...). |
| `level` | int | `1` | The heading level, `1` to `6`. |
| `size` | string | `null` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Scales the title and the list. |
| `arrow` | string \| bool | `mdi:chevron-down` | The icon after the title, which turns while the list is open. `false` removes it. |
| `ariaLabel` | string | `Switch from <label>` | The button's accessible name, translated. |
| `position` | string | `bottom` | The side of the title the panel opens on: `top`, `bottom`, `start` or `end`. |
| `align` | string | `start` | The edge the panel is aligned to: `start`, `center` or `end`. |

### `tk:switcher.item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `href` | string | `null` | The record's URL, opened with `wire:navigate` (a full page load without Livewire). |
| `current` | bool | the `href` is the current page | Marks the current record: a check, `aria-selected` and `aria-current="page"`. |
| `exact` | bool | `false` | Only the exact path is current; without it, the pages under it (`/clients/1/edit`) are too. |
| `matchQuery` | bool | `false` | Compares the query of `href` with the current one to find the current record. |

Also takes the [element props](../guides/shared-props.md#element-props) and `disabled`, as [`tk:listbox.item`](listbox.md), which it renders.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:switcher` | default | `tk:switcher.item` tags. They come before the ones from `items`. |
| `tk:switcher.item` | default | The item content, in place of `label`. |

## Events

The list is a [`tk:command`](command.md#events): its `searched`, `filtered`, `highlighted` and `selected` events are heard through the `command:` prefix (`command:x-on:searched`). A `command:x-on:selected` replaces the one that closes the panel: call `close()` in it to keep that.

## Customization

Classes and attributes go to the wrapper around the title and the panel. To reach another element, prefix the attribute:

| Prefix | Goes to |
|--------|---------|
| `heading:` | The heading, a [`tk:heading`](heading.md) (`heading:class`, `heading:size`). |
| `trigger:` | The button inside the heading. |
| `popover:` | The [`tk:popover`](popover.md) panel. |
| `command:` | The [`tk:command`](command.md) inside it, which is `w-80` wide unless a width class is given. |
| `search:` | The search box (`search:placeholder`). |
| `item:` | Each item coming from `items`. |

```blade
<tk:switcher
    label="Acme Inc."
    heading:class="text-3xl"
    command:class="w-64"
    search:placeholder="Find a client..."
    item:icon="mdi:domain"
    :items="[
        ['label' => 'Acme Inc.', 'href' => '/clients/1'],
        ['label' => 'Globex', 'href' => '/clients/2'],
    ]"
/>
```

## Accessibility

The heading holds a `button` with an `aria-label` ("Switch from Acme Inc." by default), `aria-haspopup="listbox"`, `aria-expanded` and `aria-controls` pointing to the panel. The button is at least 44 by 44 pixels, so it is easy to hit on a touch screen. The panel follows the [`tk:command`](command.md#accessibility) pattern: a `role="combobox"` search box over a `role="listbox"` named by the title, whose items are `role="option"`; the current one has `aria-selected="true"` and its link `aria-current="page"`. The links are out of the tab order (`tabindex="-1"`): the arrows move through them and Tab leaves the panel.

| Key | Action |
|-----|--------|
| Enter / Space | On the title: opens the list and focuses the search box. |
| Arrow Down / Arrow Up | Highlights the next / previous record. Typing highlights the first match. |
| Enter | Opens the highlighted record. |
| Escape | Removes the highlight, then closes the list and returns focus to the title. |

## Behavior notes

- The panel fits small screens: the list is `w-80` (320px) wide and never wider than the viewport minus 1rem, so it fits a 375px screen.
- The search ignores case and accents and matches anywhere in the label; the list scrolls beyond a maximum height that grows with `size`.
- An item opens its `href` with `Livewire.navigate` when Livewire is on the page, and with a page load otherwise; an item with `target="_blank"`, or clicked with Ctrl, Cmd or Shift, opens in a new tab. A right click does nothing.
- Clicks inside the panel (the search box, the clear button) keep it open; selecting a record, a click outside or Escape closes it.

## Related

- [Command](command.md): the searchable list alone, or as a command palette in a modal.
- [Dropdown](dropdown.md): a button that opens a menu or any content.
- [Breadcrumb](breadcrumb.md): the path from the list to the record, for going back up.
