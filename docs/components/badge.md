# Badge

A small label for a status, a count or a tag. It can be a link or a button, and it can carry a close button to be removed. Many components take a `badge` prop that renders one next to their label.

```
tk:badge
├── tk:badge.close
└── tk:badge.group
```

`closable` renders the close button for you; `tk:badge.close` is only written to place or customize one by hand.

## Usage

```blade
<tk:badge>New</tk:badge>
```

A neutral gray pill with the text, as a `<span>`.

### Color and shape

```blade
<tk:badge
    color="green"
    icon="mdi:check"
>
    Paid
</tk:badge>
<tk:badge
    color="red"
    variant="solid"
>
    Overdue
</tk:badge>
<tk:badge
    color="blue"
    border
    rounded
    size="lg"
>
    Beta
</tk:badge>
```

By default a color gives a soft background with darker text. `variant="solid"` fills the badge with the full color, `border` outlines it and `rounded` makes it a full pill.

### Variants

```blade
<tk:badge
    color="blue"
    variant="soft"
>
    Soft
</tk:badge>
<tk:badge
    color="blue"
    variant="solid"
>
    Solid
</tk:badge>
<tk:badge
    color="blue"
    variant="outline"
>
    Outline
</tk:badge>
<tk:badge
    color="blue"
    variant="subtle"
>
    Subtle
</tk:badge>
```

- `soft` (the default): a soft background in the color, with darker text.
- `solid`: the full color, with light text.
- `outline`: no background, a border and text in the color. `border="dashed"` or `border="dotted"` changes its line.
- `subtle`: a faint gray background, with text in the color, for many badges side by side.

`variant="soft"` on a tag undoes a variant set for every badge in `tallkit.defaults`.

### From an enum

```php
namespace App\Enums;

enum InvoiceStatus: string
{
    case Paid = 'paid';
    case Overdue = 'overdue';

    public function label(): string
    {
        return $this === self::Paid ? __('Paid') : __('Overdue');
    }

    public function color(): string
    {
        return $this === self::Paid ? 'green' : 'red';
    }

    public function icon(): string
    {
        return $this === self::Paid ? 'mdi:check' : 'mdi:alert';
    }
}
```

```blade
<tk:badge :value="App\Enums\InvoiceStatus::Paid" />
<tk:badge :value="$invoice->status" />
```

`value` takes an enum, or any object, and shows what it says of itself: its `label()`, `color()` and `icon()` methods. An enum without `label()` shows its case name, and a plain value shows as the text. The label is shown as given, not translated again (translate it in `label()`). `label`, `color` and `icon` written on the tag win.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl'] as $size)
    <tk:badge
        :$size
        color="blue"
        icon="mdi:star"
    >
        {{ $size }}
    </tk:badge>
@endforeach
```

`size` sets the font size, the padding and the icon size, from `xs` to `3xl`.

### Icons, kbd and suffix

```blade
<tk:badge
    color="green"
    icon="mdi:check"
>
    Paid
</tk:badge>
<tk:badge
    color="amber"
    icon-trailing="mdi:chevron-down"
>
    Pending
</tk:badge>
<tk:badge kbd="⌘K">Search</tk:badge>
<tk:badge
    color="sky"
    suffix="12"
>
    Messages
</tk:badge>
```

The element props work on a badge: `icon`, `icon-trailing`, `kbd` and `suffix` sit around the text.

### Status dot

```blade
<tk:badge
    dot
    color="green"
    label="Up to date"
/>
<tk:badge
    dot
    pulse
    color="red"
    label="Live"
/>
```

Only a colored dot, with no background or text: the label is its tooltip and the name screen readers read. `pulse` adds a ring that keeps growing and fading, for something live; it stays still for users who prefer reduced motion.

### Link or action

```blade
<tk:badge
    href="/orders?status=paid"
    color="green"
>
    Paid
</tk:badge>
<tk:badge
    wire:click="filter('paid')"
    color="green"
>
    Paid
</tk:badge>
<tk:badge x-on:click="$dispatch('open-filters')">3 filters</tk:badge>
```

```php live
public string $status = 'all';

public function filter(string $status): void
{
    $this->status = $status;
}
```

With `href` or `route` the badge is an `<a>`. With a click handler (`wire:click`, `x-on:click` or `@click`) it is a `<button>`. Both get a hover background and are reachable with the keyboard.

### Disabled

```blade
<tk:badge
    href="/orders?status=paid"
    color="green"
    disabled
>
    Paid
</tk:badge>
<tk:badge
    x-on:click="alert('Never runs')"
    color="red"
    disabled
>
    Overdue
</tk:badge>
```

`disabled` turns a link or action badge off: the link loses its `href` and gets `aria-disabled`, the button gets `disabled`.

### Closable

```blade
<tk:badge
    closable
    x-on:dismissed="$wire.dismissTip('shipping')"
>
    Free shipping this week
</tk:badge>
```

```php live
public array $dismissed = [];

public function dismissTip(string $tip): void
{
    $this->dismissed[] = $tip;
}
```

A close button sits at the end of the badge. Clicking it fades the badge out and fires `dismissed`.

### Close icon and confirmation

```blade
<tk:badge
    closable="mdi:check"
    color="green"
>
    Done
</tk:badge>
<tk:badge
    closable
    color="amber"
    x-on:before-dismiss="if (! confirm('Remove?')) $event.preventDefault()"
>
    Asks first
</tk:badge>
```

`closable` takes an icon for the close button, and `before-dismiss` can cancel the dismissal with `$event.preventDefault()`.

### Tags from data

```blade
@foreach ($tags as $tag)
    <tk:badge
        wire:key="tag-{{ $tag['id'] }}"
        href="/tags/{{ $tag['slug'] }}"
        closable
        close:wire:click="removeTag({{ $tag['id'] }})"
    >
        {{ $tag['name'] }}
    </tk:badge>
@endforeach
```

```php live
public array $tags = [
    ['id' => 1, 'slug' => 'laravel', 'name' => 'Laravel'],
    ['id' => 2, 'slug' => 'livewire', 'name' => 'Livewire'],
    ['id' => 3, 'slug' => 'alpine', 'name' => 'Alpine.js'],
];

public function removeTag(int $id): void
{
    $this->tags = array_values(array_filter($this->tags, fn (array $tag) => $tag['id'] !== $id));
}
```

Each tag links to its page and has its own close button; `close:` attributes go to that button, so it calls the action that removes the tag on the server. Clicking the close never follows the link.

### A group with a limit

```blade
<tk:badge.group
    :items="['Laravel', 'Livewire', 'Alpine', 'Tailwind', 'PHP']"
    max="3"
    color="blue"
/>
```

One badge per item, up to `max`, then a "+N" badge for the rest. Screen readers hear "2 more" instead of "+2". The items are shown as written, not translated.

## Props

### `tk:badge`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The text, translated. The default slot does the same without translating. |
| `color` | string | neutral gray | A palette color (`red`, `orange`, `amber`, `yellow`, `lime`, `green`, `emerald`, `teal`, `cyan`, `sky`, `blue`, `indigo`, `violet`, `purple`, `fuchsia`, `pink`, `rose`, `slate`, `gray`, `zinc`, `stone`, plus the ones in `tallkit.colors`), `accent` or `inverse`. |
| `variant` | string | `soft` | The look: `soft` (a soft background in the color), `solid` (the full color, light text), `outline` (a border and text in the color, no background) or `subtle` (a faint gray background, text in the color). Named as in the [variant vocabulary](../guides/colors.md#variants). |
| `value` | enum \| object \| string | `null` | Gives the label, color and icon from the value's `label()`, `color()` and `icon()` methods; an enum without `label()` shows its name, a string shows as is. The props written on the tag win. |
| `solid` | bool | `false` | Deprecated: the same as `variant="solid"`, which wins when both are given. |
| `border` | bool \| string | `false` | Draws a border: `true`, `solid`, `dashed` or `dotted`. |
| `rounded` | bool | `false` | Makes the corners fully round. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets font size, padding and icon size. |
| `closable` | bool \| string | `false` | Adds a close button. A string is the icon name for it. |
| `dot` | bool | `false` | Shows only a dot in the color, sized by `size`, with `label` as its tooltip and accessible name. `tooltip` replaces the tooltip text. Without `label` the dot is hidden from screen readers, for a dot beside a text that already says the state. |
| `pulse` | bool | `false` | With `dot`, a ring that grows and fades around it. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`icon`, `iconTrailing`, `suffix`, `kbd`...), and what makes an element a link or a button: `href`, `route`, `external`, `tooltip`, `disabled`...

### `tk:badge.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array \| Collection | `null` | The texts of the badges. |
| `max` | int | `null` | How many badges to show; the rest become one "+N" badge. `null` shows them all. |
| `color` | string | neutral gray | The color of every badge, as on `tk:badge`. |
| `size` | string | `md` | The size of every badge. |

The `badge:` prefix reaches each item's badge and `more:` the "+N" one (`more:tooltip="..."`).

### `tk:badge.close`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `icon` | string | `mdi:close` | The button icon. |
| `size` | string | `md` | Sets the icon size. |

Also accepts the [element props](../guides/shared-props.md#element-props).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:badge` | default | The badge content. A `tk:badge.close` written here makes the badge closable without the `closable` prop. |
| `tk:badge.close` | default | The button content, in place of the icon. |
| `tk:badge.group` | default | Content after the badges and the "+N", in the same row: badges written by hand, an "Add tag" button. |

## Events

Only a closable badge has events. They are dispatched on the badge's own element and do not bubble: listen on the tag itself.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:badge` | `before-dismiss` | `{ reason }` | The badge is about to close. Cancelable: `preventDefault()` keeps it. |
| `tk:badge` | `dismissed` | `{ reason }` | The fade finished and the badge is gone. |
| `tk:badge` | `restored` | | A Livewire update brought back a closed badge with new content. |

`reason` is `manual` for the close button and `programmatic` otherwise. Dispatching `tallkit:dismiss` on the badge closes it; a `reason` in its detail is passed along.

With Alpine:

```blade
<tk:badge
    closable
    x-on:before-dismiss="if (! confirm('Remove?')) $event.preventDefault()"
>
    Draft
</tk:badge>
```

Calling a Livewire action:

```blade
<tk:badge
    closable
    x-on:dismissed="$wire.hideNotice()"
>
    Notice
</tk:badge>
```

## Customization

Classes and attributes on the tag go to the badge element. To reach an inner element, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `close:` | `tk:badge` | The close button. |
| `icon:` | `tk:badge` | The icon. |
| `content:` | `tk:badge` | The element wrapping the text. |

The other prefixes of the element props work too (`icon-trailing:`, `suffix:`, `kbd:`...).

```blade
<tk:badge
    color="blue"
    class="uppercase"
    icon="mdi:star"
    icon:class="text-yellow-500"
    closable
    close:tooltip="Unpin"
>
    Pinned
</tk:badge>
```

## Accessibility

A plain badge is a `<span>` with no role: it is read as part of the text around it. As a link or a button it is a real `<a>` or `<button>`, in the tab order.

The close button is a `<button>` named after the badge, "Remove Paid" (the "Remove :name" text, translated), with a "Close" tooltip. In a badge that is both a link and closable, the two controls are siblings, never one inside the other, and each is a separate tab stop. When the badge closes with the focus on it, the focus moves to the next focusable element on the page. With `prefers-reduced-motion` the badge closes without the fade.

| Key | Action |
|-----|--------|
| Tab | Moves to the badge (when it is a link or a button), then to its close button. |
| Enter | Follows the link, runs the action or, on the close button, closes the badge. |
| Space | Runs the action or closes the badge; it does nothing on a link. |

## Behavior notes

- A closable badge that is also a link or a button renders as a `<span>` holding the two controls. `class`, `id`, `data-*` and the event listeners stay on that outer element; `href`, the click handler, `tooltip`, `aria-label` and the element props go to the inner link.
- The whole badge is the click target of the link, except the close button, which sits on top of it.
- Outside Livewire a closed badge is removed from the page. Inside a Livewire component it is hidden and stays hidden across updates, until an update changes its content: then it shows again and `restored` fires.
- To remove on the server what the badge stands for, call the action from the close button (`close:wire:click`), as in the tags example; the badge leaves with the next render.
- The close button's name comes from `label`, or from the text of the slot. When the slot has no static text (an `x-text`, for example), the name is just "Close"; give it a better one with `close:aria-label`.
- In a badge with `href`, use `closable` rather than a `tk:badge.close` of your own: a close button written in the slot ends up inside the link, and with `wire:navigate` (the default for links) clicking it closes the badge and still navigates.
- `solid` and a `variant` together: the variant wins, so `variant="soft"` undoes a `solid` set in `tallkit.defaults`.
- A long text is cut with an ellipsis when the badge has no room, and the close button stays visible.

## Related

- [Button](button.md): for an action that is not a label; a badge with a click handler is for filters and tags.
- [Alert](alert.md): a dismissible message with title, text and actions, in the page flow.
