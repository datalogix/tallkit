# Card

A bordered box with a white background and a soft shadow that groups related content: a summary, a plan, a record, a block of a form. It can carry an image on top, a header with a title and actions, and a footer. For the same title-and-body layout without the box, use `tk:section`.

## Usage

```blade
<tk:card
    title="Invoices"
    subtitle="Last 30 days"
>
    12 invoices, 3 overdue.
</tk:card>
```

The title sits at the top in bold, the subtitle under it in muted text, and a thin line separates them from the body. Everything inside the card is padded.

### Plain and with description

```blade
<tk:card>A card with only a body.</tk:card>

<tk:card
    title="Projects"
    icon="mdi:folder"
    badge="New"
    subtitle="Active work"
    description="Projects you own or were invited to."
>
    8 projects
</tk:card>
```

A card without a title is just the padded box around its body. `description` adds a paragraph under the subtitle, and `icon` and `badge` are passed to the title.

### Image and footer

```blade
<tk:card
    image="https://picsum.photos/id/1043/800/400"
    alt="Pine forest by a river under granite cliffs"
    title="Valley campsite"
    description="Riverside pitch, room for two tents."
>
    From $35 per night.

    <x-slot:footer>
        <div class="border-t border-zinc-100 px-4 py-3 dark:border-white/10">
            <tk:button variant="primary">
                Book
            </tk:button>
        </div>
    </x-slot:footer>
</tk:card>
```

The image covers the full width of the card at the top, with no padding around it, and the corners of the card clip it. The footer slot is rendered after the padded area, also edge to edge, so it brings its own padding and border.

### Header, prepend and append

```blade
<tk:card
    title="Storage"
    subtitle="Plan usage"
>
    <x-slot:header>
        <div class="bg-blue-50 px-4 py-2 text-xs font-medium text-blue-700 dark:bg-blue-500/10 dark:text-blue-300">
            Upgrade available
        </div>
    </x-slot:header>

    <x-slot:prepend>
        <tk:badge
            size="sm"
            color="green"
        >
            Active
        </tk:badge>
    </x-slot:prepend>

    <x-slot:append>
        <span class="text-xs text-zinc-500 dark:text-zinc-400">Renews on Jan 1</span>
    </x-slot:append>

    <tk:progress
        :value="64"
        label="Storage used"
    />
</tk:card>
```

The `header` slot goes edge to edge above the padded area, so it brings its own padding. `prepend` sits above the title and `append` under the subtitle and description, both still in the header.

### Header actions

```blade
<tk:card
    title="Team members"
    subtitle="Who can access this project"
>
    <x-slot:actions>
        <tk:button
            size="sm"
            icon="mdi:plus"
            wire:click="invite"
        >
            Invite
        </tk:button>
    </x-slot:actions>

    <ul>
        <li>Ana</li>
        <li>Bruno</li>
    </ul>
</tk:card>
```

```php live
public int $invited = 0;

public function invite(): void
{
    $this->invited++;
}
```

The `actions` slot is placed at the end of the header row, beside the title, and the separator is drawn under the whole row. Clicking Invite calls the Livewire action.

### Separator

```blade
<tk:card
    title="Only a title"
    separator
>
    Separator forced on.
</tk:card>

<tk:card
    title="Title"
    subtitle="With a subtitle"
    :separator="false"
>
    Separator turned off.
</tk:card>
```

The line is drawn on its own when the header has more than a title. `separator` forces it on, `:separator="false"` turns it off.

### Divided list

```blade
<tk:card
    title="Recent payments"
    subtitle="This week"
    divided
>
    <div class="flex justify-between py-3">
        <span>Ana Souza</span>
        <span>$120.00</span>
    </div>
    <div class="flex justify-between py-3">
        <span>Bruno Lima</span>
        <span>$80.00</span>
    </div>
    <div class="flex justify-between py-3">
        <span>Carla Dias</span>
        <span>$45.50</span>
    </div>
</tk:card>
```

The body puts a gap between its children (`space-y-*`, by the size), which is what a form or several blocks need but splits a list: a row's `border-b` ends up stuck to the next row. `divided` drops that gap and draws a line between the children instead, so each row brings its own vertical padding and the line sits centered between them. Rows that already have their own border can keep it and drop only the gap with `content:class="space-y-0"`. For rows with an icon, a title and actions, [`tk:item.group`](item.md) gives them ready-made, divided by lines.

### Spacing

```blade
<tk:card
    title="Shipping"
    content:class="space-y-2"
>
    <tk:text label="Ana Souza" />
    <tk:text label="12 Flower Street, Springfield" />
</tk:card>
```

The body spaces its children by the size (`space-y-6` at `md`). A `space-y-*` class in `content:class` replaces that gap, here with 8px; `space-y-0` drops it.

### Flush body

```blade
<tk:card
    title="Recent orders"
    subtitle="This week"
    flush
>
    <tk:item.group>
        @foreach ([
            ['id' => 1, 'customer' => 'Ana Souza', 'total' => '$120.00'],
            ['id' => 2, 'customer' => 'Bruno Lima', 'total' => '$80.00'],
            ['id' => 3, 'customer' => 'Carla Dias', 'total' => '$45.50'],
        ] as $order)
            <tk:item
                :href="'#order-'.$order['id']"
                :title="$order['customer']"
                :description="'Order #'.$order['id']"
                wire:key="order-{{ $order['id'] }}"
            >
                <x-slot:actions>
                    <tk:badge size="sm">{{ $order['total'] }}</tk:badge>
                </x-slot:actions>
            </tk:item>
        @endforeach
    </tk:item.group>
</tk:card>

<tk:card flush>
    <img
        src="https://picsum.photos/id/1043/800/300"
        alt="Pine forest by a river under granite cliffs"
        class="w-full"
    />
</tk:card>
```

`flush` takes the padding off the body on the sides and at the bottom, in every size, while the title, subtitle and actions keep theirs; without a header the body also touches the top edge. A [`tk:item.group`](item.md) placed straight in a flush body drops its own border and rounded corners, its rows line up with the title, and the hover of a linked row reaches the edges of the card. The first and last rows follow the card's corners, so their focus ring is not clipped. A [`tk:table`](table.md#in-a-flush-card) drops its border the same way and lines its first and last cells up with the title, and a [`tk:data-list`](data-list.md) lines its items up with it. Any other body content brings its own padding.

### Variants and colors

```blade
<div class="grid items-start gap-4 sm:grid-cols-2">
    <tk:card
        variant="outline"
        title="Outline"
    >
        A border only, no shadow.
    </tk:card>

    <tk:card
        variant="soft"
        title="Soft"
    >
        A gray background, no border.
    </tk:card>

    <tk:card
        variant="ghost"
        title="Ghost"
    >
        No box, only the padding.
    </tk:card>

    <tk:card
        color="blue"
        title="Blue"
    >
        A tinted border and background.
    </tk:card>

    <tk:card
        color="inverse"
        title="Inverse"
    >
        <tk:badge>New</tk:badge>
        Dark in light mode, light in dark mode.
        <tk:link href="https://tallkit.datalogix.com.br/">Read more</tk:link>
    </tk:card>
</div>
```

`variant` changes the box: `outline` keeps the border and drops the shadow and the white background, `soft` gives a light gray background (`white/5` in dark mode) without border or shadow, and `ghost` drops the box and keeps the padding, for a card inside another panel. `color` tints the box with the palette's border and soft background; with `outline` it colors the border only, with `soft` the background only. `inverse` (the default box or `soft`) is an inverted panel instead of a gray tint: dark in light mode and light in dark mode, and everything inside (fields, tables, buttons, badges, texts) drawn in the opposite [color scheme](../guides/colors.md#color-schemes). The names follow the [variant vocabulary](../guides/colors.md#variants).

### Color scheme

```blade
<tk:card
    scheme="dark"
    title="Deploy"
    subtitle="Always drawn as in dark mode."
>
    <tk:select
        label="Environment"
        :options="['production' => 'Production', 'staging' => 'Staging']"
    />
</tk:card>
```

`scheme="dark"` or `scheme="light"` draws the card and its content in that [color scheme](../guides/colors.md#color-schemes), whatever the page's mode: the select, its label and the title above take their dark colors here.

### Clickable card

```blade
<div class="grid gap-4 sm:grid-cols-2">
    <tk:card
        href="https://tallkit.datalogix.com.br/"
        target="_blank"
        title="Documentation"
        subtitle="Guides and every component."
    >
        <tk:copyable
            size="sm"
            icon="mdi:link-variant"
            label="Copy link"
            content="https://tallkit.datalogix.com.br/"
        />
    </tk:card>
    <tk:card
        href="https://github.com/datalogix/tallkit"
        target="_blank"
        color="inverse"
        title="Source code"
        subtitle="On GitHub."
    />
</div>
```

`href` (or `route` with `parameters`) makes the whole card a link: a click anywhere on it follows the link, a hover tints it and keyboard focus draws the focus outline around it. The buttons, links and fields inside keep working on their own: "Copy link" (a [`tk:copyable`](copyable.md)) copies the address and shows its "Copied" feedback without opening the page. As with [`tk:link`](link.md), an internal link gets `wire:navigate` (turn it off with `:navigate="false"`), and `target="_blank"` or `external` opens a new tab with `rel="noopener noreferrer"`. It works with every variant, color and `scheme`.

What reacts to the pointer on its own keeps it too: elements with a tooltip, embedded `iframe`, `video` and `audio`, scrollable regions (an `overflow-auto` or `overflow-scroll` class, on either axis), elements with an interactive ARIA role (`tab`, `option`, `slider`...) and those with a plain `wire:click`, `x-on:click` or `@click`. A click handler with modifiers (`x-on:click.stop`, `wire:click.prevent`) or a region of your own needs `data-tallkit-card-interactive` (or `class="pointer-events-auto"`).

### Sizes

```blade
<div class="grid items-start gap-4 sm:grid-cols-3">
    @foreach (['sm', 'md', 'lg'] as $size)
        <tk:card
            :$size
            :title="'Size '.$size"
            subtitle="Card subtitle"
        >
            Body text.
        </tk:card>
    @endforeach
</div>
```

`size` sets the font size, padding, spacing and corner radius, and is passed to the title and texts.

### Rendering from data

```blade
<div class="grid gap-4 sm:grid-cols-2">
    @foreach ($plans as $plan)
        <tk:card
            :title="$plan->name"
            :subtitle="$plan->features"
            wire:key="plan-{{ $plan->id }}"
        >
            <x-slot:actions>
                <tk:badge>{{ $plan->price }}</tk:badge>
            </x-slot:actions>

            <tk:button
                variant="primary"
                wire:click="choose({{ $plan->id }})"
            >
                Choose
            </tk:button>
        </tk:card>
    @endforeach
</div>
```

```php live
public array $planList = [
    ['id' => 1, 'name' => 'Starter', 'price' => '$9', 'features' => ['1 project', 'Email support']],
    ['id' => 2, 'name' => 'Team', 'price' => '$29', 'features' => ['10 projects', 'Priority support']],
];

public ?string $chosenPlan = null;

public function with(): array
{
    return ['plans' => collect($this->planList)->map(fn (array $plan) => (object) $plan)];
}

public function choose(int $id): void
{
    $this->chosenPlan = collect($this->planList)->firstWhere('id', $id)['name'];
}
```

One card per plan. `features` is an array, so the subtitle becomes a bulleted list under the plan name, with the price at the end of the header row.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `title` | string \| slot | `null` | The title at the top, translated. |
| `subtitle` | string \| array \| slot | `null` | Muted text right under the title, translated. An array renders as a bulleted list. |
| `description` | string \| slot | `null` | A further paragraph under the subtitle, translated. |
| `prepend` | slot | `null` | Content above the title. Shows only when the header has something else (see the behavior notes). |
| `append` | slot | `null` | Content under the description, still in the header. |
| `actions` | slot | `null` | Content at the end of the header row, such as buttons or a badge. |
| `content` | string \| slot | `null` | Body content placed before the default slot. A string is translated. |
| `separator` | bool | automatic | `true` always draws the line between header and body; `false` never does. Left out, it is drawn when the header has a title with a subtitle, description or append, or has actions, and the card has a body. |
| `divided` | bool | `false` | A line between the children of the body in place of the gap, for a list of rows. |
| `href` | string | `null` | Makes the whole card a link. See [Clickable card](#clickable-card). |
| `route` | string \| array | `null` | A route name (or the first that exists of several) for the link, with `parameters`. |
| `parameters` | mixed | `null` | The route's parameters. |
| `navigate` | bool | automatic | `wire:navigate` on the link: on for an internal page, off for an external one or a file. `false` turns it off. |
| `external` | bool \| string | `null` | Opens the link in a new tab (`true` or a target name). `target="_blank"` on the card does the same. |
| `flush` | bool | `false` | Renders the body edge to edge: no padding on the sides and at the bottom (nor at the top without a header), while the header keeps its padding. An item group or a table in the body drops its border and lines its rows up with the title; a data list lines its items up with it. |
| `image` | string | `null` | The URL of an image shown at the top, full width. |
| `alt` | string | `''` | The image's alternative text, translated. Empty marks the image as decorative. |
| `header` | slot | `null` | Content above the padded area, under the image, edge to edge. |
| `footer` | slot | `null` | Content after the padded area, edge to edge. |
| `variant` | string | `null` | The box: left out, a white panel with a faint border and a soft shadow; `outline` (a border only), `soft` (a gray or tinted background, no border) or `ghost` (no box, the padding kept). |
| `color` | string | `null` | A color name (`blue`, `red`...) tinting the border and background; with `outline`, the border only; with `soft`, the background only. `inverse` makes the box (default or `soft`) an inverted panel. |
| `scheme` | string | `null` | `dark` or `light`: draws the card and everything inside in that [color scheme](../guides/colors.md#color-schemes) whatever the page's mode. Not with an `inverse` box, which already inverts its content. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the font size, padding, spacing and corner radius, and is passed to the title, texts, icon and badge. |

`icon` and `badge` are not props of the card but are passed to the title: `icon="mdi:folder"` puts an icon before it and `badge="New"` a badge after it.

## Slots

| Slot | Description |
|------|-------------|
| default | The body, inside the padded area under the header. |
| `header` | Content between the image and the padded area. |
| `footer` | Content after the padded area. |
| `actions` | Content at the end of the header row. |
| `prepend`, `append` | Content above the title / under the description. |

`title`, `subtitle`, `description` and `content` also accept a slot in place of the prop.

## Customization

Classes and attributes go to the card's root `<div>`. To reach an inner element, prefix the attribute:

| Prefix | Goes to |
|--------|---------|
| `image:` | The `<img>`. |
| `link:` | The stretched `<a>` of a card with `href`. |
| `section:` | The padded `<section>` holding the header and the body. |
| `title:` | The title. It is a `<p>`; `title:level="2"` makes it an `<h2>`. |
| `icon:`, `badge:` | The title's icon and badge. |
| `subtitle:` | The subtitle text. |
| `list:` | The list, when `subtitle` is an array. |
| `container:` | The element wrapping prepend, title, subtitle, description and append. |
| `actions:` | The element wrapping the actions. |
| `separator:` | The line between header and body. |
| `content:` | The element wrapping the body. |

```blade
<tk:card
    class="max-w-sm"
    title="Orders"
    title:level="2"
    section:class="p-8"
    content:class="text-zinc-500 dark:text-zinc-400"
>
    No orders yet.
</tk:card>
```

A class passed with a prefix wins over the card's default for the same property: here the padding becomes `p-8`.

## Accessibility

The card is a plain `<div>` with no role and no keyboard interaction; its content keeps the normal tab order. The title is a `<p>`: pass `title:level` to make it a real heading when the card is a section of the page. The image has an empty `alt` unless one is given, so screen readers skip it; give `alt` when the image carries information. The separator has `role="separator"`.

A card with `href` stays a `<div>` and gets a stretched link under its content, not an `<a>` around it: a link can't contain buttons or other links, and screen readers would read the whole card as the link's name. The link is named by `aria-label` on the card, else its title, else its subtitle, so give a card without a title an `aria-label`. It comes first in the tab order, before the controls inside; its focus outline goes around the card.

## Behavior notes

- The parts render in this order: image, `header` slot, the padded area (header row, separator, body), `footer` slot. Only the padded area has padding.
- With `flush`, the padding moves from the `<section>` to the header row, and the `--tallkit-card-padding` CSS variable on the section holds its width, so the body can line its content up with the title (`px-(--tallkit-card-padding)`). Restyle the flush header with `section:header:class`.
- `prepend` alone does not render the header: it shows only when there is also a title, subtitle, description, append or actions.
- A title alone does not draw the separator; add `subtitle`, `description`, `append` or `actions`, or pass `separator`.
- When a card or a table is placed directly in the body, the separator is hidden, unless `separator` is `true`.
- The body spaces its direct children apart by the size (`space-y-*`), so every row of a list placed straight in the card gets that gap. Use `divided` for a list, or wrap it in a single element. A `space-y-*` class in `content:class` replaces the gap, no `!` needed.
- The white background is in `:where()`, so a `bg-*` class on the card replaces it without `!`.
- `tk:status`, `tk:comment` and `tk:timeline` draw the same box in their `card` variant.
- With `href`, the content lets clicks through to the link (`pointer-events: none`) except what reacts to the pointer on its own (see [Clickable card](#clickable-card)), so text in the card can't be selected with the mouse. An element of your own that reacts to clicks needs `data-tallkit-card-interactive` or `class="pointer-events-auto"`; text inside a scrollable region or an element with a tooltip doesn't follow the link.
- `content="0"` renders `0`.
- Inside Livewire the card has no state of its own: every update renders it again from the props.

## Related

- [Section](section.md): the same header and body layout, without the box, padding and image.
- [Form](form.md): `tk:form.card` is a card wrapped in a form, with the session alert at the top of the body.
