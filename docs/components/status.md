# Status

A stat tile: a large value with a title and a description under it, on a soft colored background, for dashboards ("Revenue R$ 12k, +8% this month"). `tk:status.group` lays several of them out in a row that wraps.

```
tk:status.group
└── tk:status ...
```

## Usage

```blade
<tk:status
    value="R$ 12.480"
    title="Revenue"
    description="Up 8% this month"
    color="green"
/>
```

A rounded tile with a light green background, "R$ 12.480" large in the middle, "Revenue" under it and "Up 8% this month" in muted text.

### A row from data

```blade
<tk:status.group
    :items="[
        ['title' => 'Revenue', 'value' => $revenue, 'color' => 'green'],
        ['title' => 'Orders', 'value' => $orders, 'href' => '/orders', 'icon' => 'mdi:cart'],
        ['title' => 'Refunds', 'value' => $refunds, 'color' => 'red'],
    ]"
/>
```

```php live
public string $revenue = 'R$ 12.480';

public int $orders = 342;

public int $refunds = 3;
```

Three tiles in a row, each at least 10rem wide, wrapping on narrow screens. The Orders tile is a link with a cart icon and darkens on hover.

### With a trend

```blade
<tk:status
    value="34"
    title="Cancellations"
    trend="-3%"
    trend-inverse
/>
```

"-3%" under the value with a downward arrow, in green: with `trend-inverse`, falling is good.

### With a sparkline

```blade
<tk:status.group>
    <tk:status
        value="R$ 12k"
        title="Revenue"
        color="green"
        trend="+8%"
        :sparkline="[8, 9, 7, 10, 11, 10, 12]"
        sparkline:area
    />
    <tk:status
        value="34"
        title="Cancellations"
        :sparkline="[50, 44, 46, 39, 36, 34]"
    />
    <tk:status
        value="99.9%"
        title="Uptime"
        color="inverse"
        :sparkline="[99.2, 99.8, 99.5, 99.9]"
    />
</tk:status.group>
```

A small line under each value shows how it got there, scaled from its lowest to its highest point and drawn in the color of the value; `sparkline:area` fills under the line. It is plain SVG, rendered on the server: no script and no chart library.

### With extra content

```blade
<tk:status
    value="99.98%"
    title="Uptime"
>
    <tk:badge
        color="green"
        label="All systems normal"
    />
</tk:status>
```

The slot goes under the texts.

### Colors and icons

```blade
<tk:status.group>
    <tk:status
        color="green"
        value="R$ 12k"
        title="Revenue"
        description="Up 8% this month"
        icon="mdi:cash"
    />
    <tk:status
        color="blue"
        value="1,204"
        title="Visitors"
        description="Up 3% this week"
        icon="mdi:account-group"
    />
    <tk:status
        color="red"
        value="3"
        title="Refunds"
        description="Down 2 since yesterday"
        icon="mdi:cash-refund"
    />
    <tk:status
        color="amber"
        value="18"
        title="Pending"
        icon="mdi:clock-outline"
    />
    <tk:status
        color="violet"
        value="4.8"
        title="Rating"
        icon="mdi:star"
    />
    <tk:status
        value="27"
        title="Tickets"
        icon="mdi:lifebuoy"
    />
    <tk:status
        color="inverse"
        value="99.9%"
        title="Uptime"
        icon="mdi:server"
    />
</tk:status.group>
```

`color` tints the background and the value; without it the tile is gray. `inverse` inverts the tile instead, dark in light mode and light in dark mode, with its texts, icon and trend in the opposite color. `icon` sits before the texts.

### Card variant

```blade
<tk:status.group variant="card">
    <tk:status
        value="128"
        title="Active users"
    />
    <tk:status
        value="342"
        title="Orders"
        href="/orders"
        icon="mdi:cart"
    />
    <tk:status
        value="R$ 12k"
        title="Revenue"
        color="green"
    />
</tk:status.group>
```

`variant="card"` gives the tiles the look of `tk:card`, for dashboards that mix them: a white background (`zinc-800` in dark mode), a thin border and a soft shadow instead of the gray or tinted background. A tile with `href` darkens its border on hover; `color` still tints the value. On the group, it is passed to every tile, written by hand or from `items`.

### Outline, ghost and solid variants

```blade
<tk:status.group variant="outline">
    <tk:status
        value="128"
        title="Active users"
    />
    <tk:status
        value="R$ 12k"
        title="Revenue"
        color="green"
    />
</tk:status.group>

<tk:status.group
    variant="ghost"
    class="mt-4"
>
    <tk:status
        value="342"
        title="Orders"
        href="/orders"
    />
    <tk:status
        value="3"
        title="Refunds"
        color="red"
    />
</tk:status.group>

<tk:status.group
    variant="solid"
    class="mt-4"
>
    <tk:status
        value="99.98%"
        title="Uptime"
    />
    <tk:status
        value="18"
        title="Pending"
        color="amber"
    />
</tk:status.group>
```

- `outline`: no background, a thin border (in the tint of `color`, when given); a link tile gets a soft background on hover.
- `ghost`: no background and no border, for tiles inside a card or a panel; a link tile gets a soft background on hover.
- `soft`: the default look, written out so a tile can undo the group's variant, or one set in `tallkit.defaults`.
- `solid`: a strong background, dark gray (light gray in dark mode) or the solid shade of `color`, with the value and the texts in its contrasting text color. The trend keeps its arrow but takes that text color too.

### Trend colors

```blade
<tk:status.group>
    <tk:status
        value="R$ 12k"
        title="Revenue"
        trend="+8%"
    />
    <tk:status
        value="18"
        title="Refunds"
        trend="-2%"
    />
    <tk:status
        value="1,204"
        title="Visitors"
        trend="0%"
    />
</tk:status.group>
```

The trend's color comes from its sign: "+8%" is green with an upward arrow, "-2%" red with a downward one, and "0%" has neither color nor arrow.

### Sizes

```blade
<tk:status.group>
    @foreach (['sm', 'md', 'lg'] as $size)
        <tk:status
            :$size
            value="42"
            :title="'Size '.$size"
        />
    @endforeach
</tk:status.group>
```

`size` sets the value size and the padding of the tile.

### Prepend, append and actions

```blade
<tk:status
    value="99%"
    title="Availability"
>
    <x-slot:prepend>
        <tk:badge
            size="sm"
            color="green"
        >
            Live
        </tk:badge>
    </x-slot:prepend>
    <x-slot:append>
        <tk:text
            size="xs"
            variant="subtle"
            label="Last 30 days"
        />
    </x-slot:append>
    <x-slot:actions>
        <tk:button
            size="sm"
            label="Details"
        />
    </x-slot:actions>
</tk:status>
```

`prepend` goes before the value, `append` after the texts and `actions` holds the tile's buttons.

### Group size

```blade
<tk:status.group size="sm">
    <tk:status
        value="128"
        title="Active users"
    />
    <tk:status
        value="12"
        title="New today"
        color="green"
    />
    <tk:status
        value="2"
        title="Churned"
        color="red"
    />
</tk:status.group>
```

`size` on the group is passed to every tile, written by hand or from `items`, and also sets the gap between them.

## Props

### `tk:status`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `value` | string \| int \| slot | `null` | The large value. |
| `title` | string \| slot | `null` | The text under the value, translated. |
| `description` | string \| slot | `null` | Muted text under the title, translated. |
| `trend` | string \| int \| float \| slot | `null` | A change shown under the value (`+8%`), with an arrow and a color from its sign: up and green for `+` or a positive number, down and red for `-` or a negative one, no arrow and no color for `0` or text without a sign. The green and red are a shade deeper than the palettes' text (800, 200 in dark mode), for 4.5:1 on every tile. |
| `sparkline` | array | `null` | Numbers drawn as a small line under the value, oldest first, with a [`tk:sparkline`](sparkline.md). |
| `trendInverse` | bool | `false` | Swaps the colors, for a number that is better when it falls (cancellations, response time). |
| `icon` | string \| slot | `null` | An icon before the texts. |
| `color` | string | gray | A color name for the background and the value (`green`, `red`, `blue`...); with `card`, for the value only; with `outline`, for the border and the value; with `ghost`, for the value and the hover; with `solid`, for the background only. `inverse` inverts the soft tile (dark in light mode, light in dark mode). |
| `href` | string | `null` | Makes the tile a link. |
| `variant` | string | `null` | The tile's look: `soft` (the default, a gray or tinted background), `card` (white, with a border and a shadow, like `tk:card`), `outline` (a border only), `ghost` (nothing around the content) or `solid` (a strong background). Inherited from the group. Named as in the [variant vocabulary](../guides/colors.md#variants). |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the value size and the padding. Inherited from the group. |
| `prepend`, `append`, `actions` | slot | `null` | Content before the value, after the texts, and actions. |

### `tk:status.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array | `null` | The tiles, as arrays of `tk:status` props. |
| `size` | string | `md` | Passed to every tile; also sets the gap. |
| `variant` | string | `null` | Passed to every tile (`soft`, `card`, `outline`, `ghost` or `solid`). |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:status` | default | Content under the texts. |
| `tk:status.group` | default | Tiles written by hand, after those from `items`. |

## Customization

Classes and attributes on `tk:status` go to the texts block; the tile itself and the value take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:status` | The tile (`container:class="min-h-32"`). |
| `value:` | `tk:status` | The large value. |
| `trend:` | `tk:status` | The trend text. |
| `sparkline:` | `tk:status` | The [`tk:sparkline`](sparkline.md): its props (`sparkline:area`, `sparkline:min="0"`, `sparkline:label`) and attributes (`sparkline:class="h-12"`). |

```blade
<tk:status
    value="342"
    title="Orders"
    container:class="border"
    value:class="tabular-nums"
/>
```

## Accessibility

The value and texts are read in order, as plain text; a tile with `href` is a link whose name is its whole text. The value is not a heading: put a heading above the group when the dashboard needs one. A sparkline is an image named by its first and last values ("Trend: from 50 to 34"), since the tile states only the last one; give it a better name with `sparkline:label`, or hide it from screen readers with `:sparkline:label="false"` when the texts already tell the story.

## Behavior notes

- A number at the start of a text `trend` (`-3%`, `+12 since yesterday`) is wrapped in `<bdi dir="ltr">`, so a right-to-left page shows its sign in front of it instead of "3%-". `description` is shown as written: keep a signed number out of its start, or pass it as the trend.

## Related

- [Card](card.md): a box for any content.
- [Badge](badge.md): a small label for a state.
- [Chart](chart.md): the trend behind the numbers, with axes and tooltips.
- [Sparkline](sparkline.md): the same small line on its own, in a table cell or a card.
