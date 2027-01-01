# Nav

A navigation menu of links, in a row for a header or in a column for a sidebar, with the current page highlighted by an indicator that slides from item to item. Items can be grouped under headings, collapsed in expandable groups, or opened as a dropdown.

```
tk:nav
├── tk:nav.item
├── tk:nav.group
│   └── tk:nav.item ...
└── tk:nav.menu
    └── tk:menu.item ...
```

## Usage

```blade
<tk:nav
    label="Main menu"
    :items="[
        ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
        ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart', 'badge' => 3],
        ['label' => 'Customers', 'href' => '/customers', 'icon' => 'mdi:account-group'],
    ]"
/>
```

Three links in a row, each with its icon; Orders has a "3" badge. The link to the current page (or a page under it) has `aria-current="page"` and a light background that slides to the clicked link when the user navigates with `wire:navigate`.

### In a sidebar

```blade
<tk:nav
    list
    label="Main menu"
>
    <tk:nav.item
        href="/dashboard"
        icon="mdi:view-dashboard"
        label="Dashboard"
    />

    <tk:nav.group label="Sales">
        <tk:nav.item
            href="/orders"
            label="Orders"
        />
        <tk:nav.item
            href="/invoices"
            label="Invoices"
        />
    </tk:nav.group>

    <tk:nav.group
        label="Settings"
        expandable
        :expanded="request()->is('settings/*')"
    >
        <tk:nav.item
            href="/settings/profile"
            label="Profile"
        />
        <tk:nav.item
            href="/settings/team"
            label="Team"
        />
    </tk:nav.group>
</tk:nav>
```

A vertical list. "Sales" is a muted heading over its links. "Settings" is a button with a chevron that shows and hides its links, indented with a guide line, open only on the settings pages.

### Indicator styles

```blade
<tk:nav
    indicator="line-bottom"
    :items="$tabs"
/>
<tk:nav
    list
    indicator="line-left"
    :items="$links"
/>
<tk:nav
    :items="$links"
    :indicator="false"
/>
```

```php live
public array $tabs = [
    ['label' => 'Overview', 'href' => '/customers/42'],
    ['label' => 'Orders', 'href' => '/customers/42/orders'],
    ['label' => 'Invoices', 'href' => '/customers/42/invoices'],
];

public array $links = [
    ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
    ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart', 'badge' => 3],
    ['label' => 'Customers', 'href' => '/customers', 'icon' => 'mdi:account-group'],
    ['label' => 'Reports', 'href' => '/reports', 'icon' => 'mdi:chart-bar'],
];
```

A line under the current item, as in tabs; a line beside it in a vertical list; and no sliding indicator, only a background on the current item.

### A dropdown inside the nav

```blade
<tk:nav>
    <tk:nav.item
        href="/"
        label="Home"
    />

    <tk:nav.menu
        label="Products"
        :items="[
            ['label' => 'Analytics', 'href' => '/products/analytics'],
            ['label' => 'Automation', 'href' => '/products/automation'],
        ]"
    />
</tk:nav>
```

"Products" looks like the other items, with a chevron, and opens a [`tk:menu`](menu.md) with its links.

### Items in the slot

```blade
<tk:nav label="Mailbox">
    <tk:nav.item
        href="/inbox"
        icon="mdi:inbox"
        label="Inbox"
        badge="12"
    />
    <tk:nav.item
        href="/drafts"
        icon="mdi:file-document-edit"
        label="Drafts"
    />
    <tk:nav.item
        href="/sent"
        icon="mdi:send"
        label="Sent"
    />
    <tk:nav.item
        href="/settings"
        icon="mdi:cog"
        aria-label="Settings"
    />
</tk:nav>
```

`tk:nav.item` takes the element props (`icon`, `badge`, `iconDot`...). The last item has no label, so it is square, an icon-only link named by `aria-label`.

### Line on top

```blade
<tk:nav
    indicator="line-top"
    label="Reports"
    :items="[
        ['label' => 'Sales', 'href' => '/reports/sales'],
        ['label' => 'Stock', 'href' => '/reports/stock'],
        ['label' => 'Customers', 'href' => '/reports/customers'],
    ]"
/>
```

In a row, `line-top` draws the line above the current item instead of under it.

### Accent and sizes

```blade
<tk:nav
    variant="accent"
    label="Accent"
    :items="$links"
/>

@foreach (['xs', 'sm', 'lg'] as $size)
    <tk:nav
        :$size
        :label="'Size '.$size"
        :items="$links"
    />
@endforeach
```

```php live
public array $links = [
    ['label' => 'Dashboard', 'href' => '/dashboard', 'icon' => 'mdi:view-dashboard'],
    ['label' => 'Orders', 'href' => '/orders', 'icon' => 'mdi:cart', 'badge' => 3],
    ['label' => 'Customers', 'href' => '/customers', 'icon' => 'mdi:account-group'],
];
```

The first nav colors the current item, its text and its indicator, with the accent color instead of the neutral one. The others go from small to large: `size` takes `xs` to `3xl`, and the items inherit it, with their icons and badges.

### Scrollable

```blade
<div class="max-w-sm">
    <tk:nav
        scrollable
        indicator="line-bottom"
        label="Months"
    >
        @foreach (['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September'] as $month)
            <tk:nav.item
                :href="'/reports/'.strtolower($month)"
                :label="$month"
            />
        @endforeach
    </tk:nav>
</div>
```

In a row, `scrollable` scrolls the items horizontally when they do not fit, instead of wrapping them.

### With Livewire

```blade
<tk:nav
    indicator="line-bottom"
    label="Customer sections"
>
    @foreach (['overview' => 'Overview', 'orders' => 'Orders', 'invoices' => 'Invoices'] as $key => $label)
        <tk:nav.item
            wire:key="section-{{ $key }}"
            action="$set('section', '{{ $key }}')"
            :current="$section === $key"
            :$label
        />
    @endforeach
</tk:nav>

<tk:nav
    list
    label="Reports menu"
>
    <tk:nav.group
        label="Reports"
        expandable
        :expanded="false"
        x-on:opened="$wire.loadReports()"
    >
        <tk:nav.item
            href="/reports/sales"
            label="Sales"
        />
        <tk:nav.item
            href="/reports/stock"
            label="Stock"
        />
    </tk:nav.group>
</tk:nav>
```

```php live
public string $section = 'overview';

public int $reportsLoaded = 0;

public function loadReports(): void
{
    $this->reportsLoaded++;
}
```

Items with `action` are buttons that switch a section without leaving the page, and `current` follows `$section`, so the line slides to the chosen one. The expandable group fires `opened` and `closed`: opening Reports calls `loadReports()`, which counts in `$reportsLoaded`.

## Props

### `tk:nav`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array \| Collection | `null` | The items, rendered before the slot. Each is an array of `tk:nav.item` props and attributes. |
| `label` | string | `null` | The accessible name of the `<nav>`, translated. Give one when the page has more than one nav. An `aria-label` given instead is translated too. |
| `list` | bool | `false` | Lays the items out in a column, for sidebars. |
| `indicator` | string \| false | `bg` | The highlight of the current item: `bg` (a sliding background), `line-top` or `line-bottom` (in a row), `line-left` or `line-right` (in a list). `false` highlights with a fixed background, without animation. |
| `persist` | bool | `null` | With Livewire (any value but `false`), keeps the indicator across `wire:navigate` page changes (it is `@persist`ed), so it slides to the new page's item. `false` leaves it out. Inside an element you persist yourself (a persisted `tk:sidebar`, an `@persist` block) it is not needed: the indicator drops its own `@persist` there by itself. Ignored when `indicator` is `false`. |
| `variant` | string | `null` | `accent` colors the current item with the accent color; it is kept as an alias of `color="accent"`. |
| `color` | string | `null` | Colors the current item and the indicator: `accent` (as `variant="accent"`), `inverse` or a color name (`blue`, `green`...). Inside a frame (a header, sidebar or aside with a `color` or `variant` frame), they take the frame's text color instead. |
| `scrollable` | bool | `false` | In a row, scrolls horizontally when the items do not fit. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Inherited by the items. |

### `tk:nav.item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The link text, translated. |
| `square` | bool | auto | Equal padding on all sides, for an icon-only item. On by default when there is no label. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`icon`, `badge`, `iconDot`...) and the link props of [Element](element.md#props) (`href`, `route`, `current`, `exact`...). `size`, `variant`, `color` and `indicator` are inherited from the nav; `variant` and `color` only from the nav itself, never from a component around it (a `tk:card color="red"`).

### `tk:nav.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string | `null` | The heading of the group. Without it, the group only spaces its items. |
| `expandable` | bool | `false` | Turns the heading into a button that shows and hides the items. Needs a `label`. |
| `expanded` | bool | `true` | With `expandable`, whether the group starts open. |
| `line` | bool | `true` | With `expandable`, indents the items with a guide line. |
| `collapse` | bool \| string | `false` | With `expandable`, animates opening and closing; a string is passed as `x-collapse` modifiers. |

### `tk:nav.menu`

Takes the props of `tk:nav.item` for its button, and `items`, `keepOpen` and `animation` for the [`tk:menu`](menu.md) it opens. `:animate="false"` keeps the chevron still.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:nav` | default | The items, after those from `items`. |
| `tk:nav.item` | default | The link text, in place of `label`. |
| `tk:nav.group` | default | The items of the group. |
| `tk:nav.menu` | default | The menu items, after those from `items`. |

## Events

An expandable `tk:nav.group` dispatches these on its own element; they do not bubble.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:nav.group` | `opened` | | The group was expanded. |
| `tk:nav.group` | `closed` | | The group was collapsed. |

```blade
<tk:nav.group
    label="Reports"
    expandable
    @opened="$wire.loadReports()"
>
    <tk:nav.item
        href="/reports/sales"
        label="Sales"
    />
</tk:nav.group>
```

## Customization

Classes and attributes on `tk:nav` go to the `<nav>`. To reach the parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `item:` | `tk:nav` | Each item rendered from `items`. A value set in the item itself wins; classes are added. |
| `indicator:` | `tk:nav` | The sliding indicator. |
| `trigger:`, `line:` | `tk:nav.group` | With `expandable`, the expand button and the guide line. |
| `container:` | `tk:nav.group` | The element around the items, in a group with a `label`. |
| `heading:` | `tk:nav.group` | The heading of a group with a `label` that is not expandable. |
| `dropdown:`, `menu:` | `tk:nav.menu` | The dropdown and the menu. |

```blade
<tk:nav
    list
    :items="$links"
    class="gap-1"
    item:class="rounded-full"
    indicator:class="bg-blue-500/10"
/>
```

## Accessibility

A native `<nav>` landmark, named by `label`, with real links. The current page's link has `aria-current="page"`. In forced colors mode (Windows high contrast) it is filled with the highlight color, and its focus outline is drawn in the system text color around it, also in an accent or colored sidebar. An expandable group's button has `aria-expanded` and `aria-controls`, and the indicator is decorative.

## Behavior notes

- With Livewire installed, the indicator is kept across `wire:navigate` page changes (it is `@persist`ed), so it slides from the old page's item to the new one. In a nav you persist yourself (a persisted sidebar), the indicator drops its own `@persist` when it starts, because Livewire cannot put back a persisted element nested in another; it then travels with your persisted element and still slides when the current link changes. In a persisted element, `data-current` and `aria-current="page"` move to the link of the new page by the rule the server uses (a page under the link's path counts, `exact` and `matchQuery` apply), see [Element](element.md#behavior-notes). No `:persist="false"` is needed there. The nav is matched between pages by its `id`, or by its order among the navs of the page when it has none: give it an `id` when the pages render a different number of navs before it, and always when the nav is inside a Livewire component, whose id is part of the generated key and changes on every page. It does not animate when the user prefers reduced motion.
- The indicator moves when the nav or its links change size, the nav scrolls, the window is resized, the current link changes or the page changes with `wire:navigate`. Content inserted above the nav that does not change the nav's size (a banner shown by a Livewire update, for instance) leaves the indicator out of place until one of these happens.
- An expandable group keeps the state the user left it in across Livewire updates.
- A slot that starts with a `<nav>` is rendered as it is, without a second `<nav>` around it.

## Related

- [Layout](layout.md): sidebar and header layouts with the nav already in place.
- [Breadcrumb](breadcrumb.md): the path to the current page.
- [Tab](tab.md): tabs that switch content on the same page instead of navigating.
- [Menu](menu.md): the dropdown `tk:nav.menu` opens.
