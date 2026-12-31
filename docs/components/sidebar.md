# Sidebar

The navigation column of an app layout, on the start side of the page. On large screens it is always there; with `stashable`, below the `lg` breakpoint it hides off-screen and slides in as a drawer over a dimmed page, opened by a `tk:sidebar.toggle` button.

```
tk:sidebar
├── tk:sidebar.toggle (close button, optional)
└── content

tk:sidebar.toggle (open button, in the header)
```

## Usage

```blade
<div class="min-h-screen">
    <tk:sidebar
        sticky
        stashable
    >
        <tk:sidebar.toggle
            icon="mdi:close"
            class="lg:hidden"
        />
        <tk:brand />
        <tk:nav
            list
            :items="$menu"
        />
    </tk:sidebar>

    <tk:header>
        <tk:sidebar.toggle class="lg:hidden" />
    </tk:header>

    <tk:main>
        <tk:heading
            level="1"
            label="Dashboard"
        />
    </tk:main>
</div>
```

```php live
public array $menu = [
    ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
    ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart', 'badge' => '3'],
    ['label' => 'Customers', 'href' => '/customers', 'icon' => 'mdi:account-group'],
    ['label' => 'Settings', 'href' => '/settings', 'icon' => 'mdi:cog'],
];
```

On large screens, a 16rem gray column on the left with the brand and the menu, staying in view while the page scrolls. On small screens the column is hidden and the header shows a menu button; tapping it slides the sidebar in over a dark backdrop and moves the focus into it. The close button, the backdrop, or Escape slide it out and return the focus to the menu button.

### Two sidebars

```blade
<tk:sidebar
    name="filters"
    stashable
    aria-label="Filters"
>
    <tk:checkbox
        name="in_stock"
        label="In stock"
    />
    <tk:checkbox
        name="on_sale"
        label="On sale"
    />
</tk:sidebar>

<tk:sidebar.toggle
    name="filters"
    icon="mdi:filter"
    label="Filters"
/>
```

Toggles and sidebars are paired by `name`, so a page can have more than one drawer. Without a name, they pair with the unnamed sidebar.

### Collapsing to icons

```blade
<div class="min-h-screen">
    <tk:sidebar
        collapsible
        sticky
    >
        <tk:sidebar.collapse />
        <tk:brand />
        <tk:nav
            list
            :items="$menu"
        />
        <p class="in-data-collapsed:hidden">Plan: Pro</p>
    </tk:sidebar>

    <tk:main>
        <tk:heading
            level="1"
            label="Orders"
        />
    </tk:main>
</div>
```

```php live
public array $menu = [
    ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
    ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart', 'badge' => '3'],
    ['label' => 'Customers', 'href' => '/customers', 'icon' => 'mdi:account-group'],
    ['label' => 'Settings', 'href' => '/settings', 'icon' => 'mdi:cog'],
];
```

On large screens a button with a double chevron narrows the sidebar to a 4rem column with the brand logo and the nav icons; each nav item then shows its name as a tooltip beside it, on the right (on the left in right-to-left pages), and its label and badge stay its accessible name, only visually hidden. Clicking it again brings the labels back. The choice is kept in the browser for the next visits. Content of your own hides with the `in-data-collapsed:` variant (`in-data-collapsed:hidden`). Below `lg` the sidebar always shows its labels.

### From your own code

```blade
<button x-on:click="$dispatch('tallkit:sidebar-toggle', { name: 'filters' })">Filters</button>
```

`tallkit:sidebar-toggle` and `tallkit:sidebar-close` events dispatched with the sidebar's `name` open or close a stashable sidebar. Each change, and the start of a stashable sidebar, dispatches `tallkit:sidebar-state` on `window` with `{ name, opened }`. A `tallkit:sidebar-collapse` event on `window` with the sidebar's `name` collapses or expands a collapsible sidebar, as `tk:sidebar.collapse` does; each change, and its start, dispatches `tallkit:sidebar-collapsed` on `window` with `{ name, collapsed }`.

### Kept across pages

```blade
<tk:sidebar
    name="docs"
    persist
    sticky
    stashable
    variant="ghost"
>
    <tk:nav
        list
        :items="$menu"
    />
</tk:sidebar>
```

```php live
public array $menu = [
    ['label' => 'Introduction', 'href' => '/docs', 'icon' => 'mdi:book-open-outline'],
    ['label' => 'Installation', 'href' => '/docs/installation', 'icon' => 'mdi:download'],
    ['label' => 'Configuration', 'href' => '/docs/configuration', 'icon' => 'mdi:cog-outline'],
    ['label' => 'Components', 'href' => '/docs/components', 'icon' => 'mdi:puzzle-outline'],
];
```

With `wire:navigate` links, the sidebar stays on screen while the page changes: the menu keeps its scroll, the nav's indicator slides to the new page's link, and on small screens the drawer closes. On the first load the current page's link is scrolled into view. `variant="ghost"` leaves the column without background or border, as in a docs site, and gives the drawer a background.

### Variants

```blade
<div class="grid gap-4 sm:grid-cols-3">
    @foreach (['subtle', 'strong', 'inverse', 'accent', 'blue', 'ghost'] as $variant)
        <tk:sidebar
            :name="$variant"
            :$variant
            :class="in_array($variant, ['subtle', 'strong']) ? 'w-full rounded-lg border' : 'w-full rounded-lg'"
        >
            <tk:brand
                :logo="false"
                name="Acme"
                size="sm"
            />
            <tk:nav
                list
                :items="[['label' => 'Dashboard', 'icon' => 'mdi:home', 'href' => '#', 'current' => true], ['label' => 'Invoices', 'icon' => 'mdi:file-document-outline', 'href' => '#']]"
            />
        </tk:sidebar>
    @endforeach
</div>
```

`variant` sets the background, as on [`tk:header`](header.md#variants): `subtle` (white, near black in dark mode) and `strong` keep the border on the side facing the content; `inverse`, `accent` and a color name (`blue`, `green`...) fill the column and give the nav, the brand and the plain buttons inside their text color; `ghost` and `none` leave the column without background or border, and give the drawer the page's background.

## Props

### `tk:sidebar`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | `null` | Pairs the sidebar with toggles of the same name. |
| `sticky` | bool | `false` | Keeps the sidebar in view while the page scrolls, scrolling inside it when its content is taller than the viewport. |
| `stashable` | bool | `false` | Below `lg`, hides the sidebar and opens it as a drawer. |
| `collapsible` | bool | `false` | From `lg`, lets a `tk:sidebar.collapse` button narrow the sidebar to its icons (4rem), remembered in the browser. |
| `persist` | bool \| string | `false` | With Livewire, keeps the sidebar across `wire:navigate` page changes, with the scroll of the sidebar and of what scrolls inside it. A string is the persist key; by default it is `sidebar-` followed by the `name` (`sidebar-main` without one), so give each persisted sidebar of a page its own `name`. |
| `scrollToCurrent` | bool | `true` | Scrolls the current page's link (`data-current` or `aria-current="page"`) to the middle when it is out of view, on page load and when the drawer opens. It scrolls the sidebar, or the nav inside it when that is what scrolls, never the page. |
| `variant` | string | light gray panel | The background: `subtle`, `strong` (both with the border), `inverse`, `accent`, a color name (`blue`, `green`...), or `ghost`/`none` (no background nor border, a background only on the drawer). An unknown value gives the default panel. `inverse`, `accent` and the color names are aliases of `color`. Named as in the [variant vocabulary](../guides/colors.md#variants). |
| `color` | string | `null` | A frame in a palette: `accent`, `inverse` or a color name (`blue`, `green`...). Takes precedence over `variant`. The current nav item and its indicator take the frame's text color. |
| `scheme` | string | `null` | `dark` or `light`: draws the sidebar and its content in that [color scheme](../guides/colors.md#color-schemes) whatever the page's mode. With `accent`, use the scheme that matches your accent; `inverse` ignores it. |
| `ariaLabel` | string | `null` | Names the sidebar as a `region` landmark, translated. |

### `tk:sidebar.collapse`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | `null` | The sidebar it collapses and expands. |

A [`tk:button`](button.md) with a double chevron, "Collapse sidebar" or "Expand sidebar" as its tooltip and name, and `aria-expanded`; hidden below `lg`. Takes the [element props](../guides/shared-props.md#element-props).

### `tk:sidebar.toggle`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | `null` | The sidebar it opens and closes. |

A [`tk:button`](button.md) with a menu icon and a "Toggle sidebar" tooltip; takes the [element props](../guides/shared-props.md#element-props) (`icon`, `label`...) and the button props (`variant`...).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:sidebar` | default | The sidebar content. |
| `tk:sidebar.toggle` | default | The button content, in place of `label`. |

## Events

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `window` | `tallkit:sidebar-state` | `{ name, opened }` | A stashable sidebar started, opened or closed. |
| `window` | `tallkit:sidebar-collapsed` | `{ name, collapsed }` | A collapsible sidebar started, collapsed or expanded. |
| `tk:sidebar` | `opened`, `closed` | | The drawer opened or closed. Dispatched on the sidebar; do not bubble. |

## Customization

Classes and attributes on `tk:sidebar` go to the column. The backdrop takes a prefix:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `backdrop:` | `tk:sidebar` | The dark backdrop behind the drawer. |

```blade
<tk:sidebar
    name="custom"
    stashable
    class="w-72 bg-white dark:bg-zinc-900"
    backdrop:class="bg-black/70"
>
    <tk:brand
        :logo="false"
        name="Acme"
        size="sm"
    />
    <tk:nav
        list
        :items="[['label' => 'Dashboard', 'icon' => 'mdi:home', 'href' => '#', 'current' => true], ['label' => 'Invoices', 'icon' => 'mdi:file-document-outline', 'href' => '#']]"
    />
</tk:sidebar>

<tk:sidebar.toggle
    name="custom"
    class="lg:hidden"
/>
```

The default width (`w-64`), padding, gap, background and border give way to classes passed on the tag.

## Accessibility

The toggle has `aria-controls` pointing to the sidebar and an `aria-expanded` that follows it. While the drawer is closed on a small screen the sidebar is `inert`, so its links are out of the tab order. Opening it moves the focus to its first focusable element; closing it returns the focus to where it was. While open on a small screen the drawer is a modal dialog (`role="dialog"`, `aria-modal="true"`, named "Sidebar" unless it has an `aria-label` or `aria-labelledby` of its own), the rest of the page is `inert` (the backdrop excepted) and the page doesn't scroll behind it; all of it is undone when the drawer closes, the screen widens or `wire:navigate` leaves the page.

| Key | Action |
|-----|--------|
| Escape | Closes the drawer, also when a tooltip inside it is open (the tooltip closes with it). An open dropdown inside it takes the Escape first, with any tooltip shown at the same time. |
| Tab / Shift+Tab | While the drawer is open on a small screen, keeps the focus inside it, wrapping from the last element to the first and back. |

## Behavior notes

- The sidebar takes the `sidebar` area of the grid that `tk:main` builds on its parent; placed right before a `tk:header`, it runs the full height of the page beside it. In any other parent it is a plain column.
- `persist` wraps the backdrop and the sidebar in an `x-persist` element (`data-tallkit-sidebar-persist`) with `display: contents`, so the sidebar is still a cell of the layout grid. It is not `x-persist` on the sidebar itself because Livewire destroys the Alpine state of the persisted element, keeping only its children's. A stashable sidebar closes when `wire:navigate` starts, persisted or not.
- A `tk:nav` inside a persisted sidebar drops its own `@persist` and travels with the sidebar: Livewire cannot put back a persisted element nested in another.
- The sidebar has `wire:ignore.self`: a Livewire update keeps the drawer open or closed.
- Until the script starts, a stashable sidebar stays hidden on small screens, so it does not flash open on load.

## Related

- [Layout](layout.md): `tk:layout.sidebar`, a complete layout with the sidebar in place.
- [Nav](nav.md): the menu usually inside it.
- [Aside](aside.md): a secondary column on the other side of the content.
