# Item

A row with an icon, a title, a description and actions, for settings and account pages and lists of things to manage. With an `href`, the whole row is a link, for lists of records (open tasks, users, contracts, documents); with `wire:click` or `action`, the whole row is a button that runs it, as in a list of notifications. `tk:item.group` lays several on one surface, divided by lines, shows an empty state when it has no rows and, with `sortable`, lets the user reorder them.

```
tk:item.group
└── tk:item ...
```

## Usage

```blade
<tk:item.group>
    <tk:item
        icon="mdi:email-outline"
        title="Email"
        description="ana@example.com"
    >
        <x-slot:actions>
            <tk:button size="sm">Change</tk:button>
        </x-slot:actions>
    </tk:item>
    <tk:item
        icon="mdi:lock-outline"
        title="Password"
        description="Changed 3 months ago"
    />
</tk:item.group>
```

A bordered box with two rows divided by a line: an envelope, "Email" in bold with the address under it in muted text, and a "Change" button at the end of the row; then the password row. On a narrow screen the button moves under the texts.

### A single item

```blade
<tk:item
    title="Two-factor authentication"
    description="Off"
/>
```

Outside a group the item has a border and rounded corners of its own.

### Linked rows in a card

```blade
<tk:card
    title="Open tasks"
    flush
>
    <tk:item.group>
        @foreach ([
            ['id' => 1, 'title' => 'Review the contract', 'client' => 'Acme', 'hours' => '2h'],
            ['id' => 2, 'title' => 'Send the invoice', 'client' => 'Globex', 'hours' => '30min'],
            ['id' => 3, 'title' => 'Call the supplier', 'client' => 'Initech', 'hours' => '1h'],
        ] as $task)
            <tk:item
                :href="'#task-'.$task['id']"
                :title="$task['title']"
                :description="$task['client']"
                wire:key="task-{{ $task['id'] }}"
            >
                <x-slot:actions>
                    <tk:badge size="sm">{{ $task['hours'] }}</tk:badge>
                </x-slot:actions>
            </tk:item>
        @endforeach
    </tk:item.group>
</tk:card>
```

A card titled "Open tasks" with three rows divided by lines, the last one without a line under it. `flush` on the card runs the group edge to edge: the rows have no border of their own, their text lines up with the title, and the hover reaches the sides and the bottom of the card. Each row shows the task in bold, the client under it in muted text and the hours in a badge at the end. The whole row is a link: it is at least 44px tall, lightens on hover and shows a focus ring when the keyboard reaches it. Internal links navigate with `wire:navigate` when Livewire is on the page. On a narrow screen the badge moves under the texts.

### Rows that run an action

```blade
<tk:item.group>
    @foreach ($notifications as $id => $notification)
        <tk:item
            wire:click="markAsRead({{ $id }})"
            wire:key="notification-{{ $id }}"
            :icon="isset($readAt[$id]) ? 'mdi:bell-outline' : 'mdi:bell-ring'"
            :title="$notification"
            :read="$readAt[$id] ?? false"
        />
    @endforeach
</tk:item.group>
```

```php live
public array $notifications = [1 => 'Invoice paid', 2 => 'New comment on Review the contract'];

public array $readAt = [];

public function markAsRead(int $id): void
{
    $this->readAt[$id] ??= now()->toDateTimeString();
}
```

Two notification rows. A click anywhere on a row, or Enter or Space when it has focus, calls `markAsRead` once: its bell stops ringing, the dot that `read` puts at the end of an unread row goes away and its title gets lighter. With `wire:click` (and its modifiers, such as `wire:click.prevent`) or `action`, the title becomes a `<button type="button">` that covers the row, with the hover, the 44px minimum height and the focus ring of a linked row. `confirm` asks before the action runs. An item with an action and no `title` keeps it on the row, as it did.

### Reordering rows

```blade
<tk:item.group
    sortable
    wire:model.live="steps"
>
    @foreach ($steps as $step)
        <tk:item
            :key="$step"
            :title="$stepTitles[$step]"
            wire:key="step-{{ $step }}"
        />
    @endforeach
</tk:item.group>
```

```php live
public array $steps = ['draft', 'review', 'publish'];

public array $stepTitles = ['draft' => 'Write the draft', 'review' => 'Review it', 'publish' => 'Publish'];
```

With `sortable`, each row with a `key` gets a grip button at its start. Dragging a row by its grip, or moving it with the keyboard, reorders the rows and sets `$steps` to the new order of keys: dropping Publish first sets it to `['publish', 'draft', 'review']`, which redraws the rows in that order. Rows without a `key` don't move: they keep their place, and the rows with a key move around them, so a row moved past one lands on its other side. Positions are counted among the rows with a key, in the announcements and in `sorted`. Keys in the model whose rows aren't shown (left out by an `@if`) keep their places: the rows shown take the places their keys held, so with `['a', 'b', 'c', 'd']` and `c` hidden, moving `b` below `d` sets `['a', 'd', 'c', 'b']`, and a row whose key the model lacks goes right after the row shown before it. Instead of `wire:model`, listen to `sorted` to run a method with the new order:

```blade static
<tk:item.group
    sortable
    x-on:sorted="$wire.reorder($event.detail.order)"
>
    @foreach ($tasks as $task)
        <tk:item
            :key="$task->id"
            :title="$task->title"
            wire:key="task-{{ $task->id }}"
        />
    @endforeach
</tk:item.group>
```

### In a form

```blade static
<form
    method="POST"
    action="/steps"
>
    @csrf
    <tk:item.group
        sortable
        name="steps"
    >
        @foreach ($steps as $step)
            <tk:item
                :key="$step->id"
                :title="$step->title"
            />
        @endforeach
    </tk:item.group>
    <tk:button type="submit">Save</tk:button>
</form>
```

With `name` (or `field:name`), a sortable group outside Livewire sends its order as one `steps[]` hidden input per key, in the order shown, so the request gets `['3', '1', '2']`. After a failed validation the rows come back in the order sent (from `old()`), and a form reset puts back the order the page loaded with.

### No rows

```blade
<tk:item.group empty="No open tasks">
    @foreach ([] as $task)
        <tk:item :title="$task" />
    @endforeach
</tk:item.group>
```

A group with no rows shows an [empty state](empty.md) in their place: an inbox icon and "No open tasks", centered. Without `empty` it says "No records found".

### A switch in the actions

```blade
<tk:item
    icon="mdi:shield-check-outline"
    title="Two-factor authentication"
    :description="$twoFactor ? 'On' : 'Off'"
>
    <x-slot:actions>
        <tk:switch
            wire:model.live="twoFactor"
            aria-label="Two-factor authentication"
        />
    </x-slot:actions>
</tk:item>
```

```php live
public bool $twoFactor = false;
```

Any control fits in `actions`; here a switch bound to `$twoFactor`, with the description following it from "Off" to "On".

### With an avatar

```blade
<tk:item.group>
    @foreach (['Ana Souza' => 'Admin', 'Bruno Reis' => 'Editor'] as $name => $role)
        <tk:item
            :title="$name"
            :description="$role"
        >
            <x-slot:icon>
                <tk:avatar
                    :$name
                    size="sm"
                />
            </x-slot:icon>
            <x-slot:actions>
                <tk:button
                    size="sm"
                    variant="ghost"
                    icon="mdi:dots-horizontal"
                    tooltip="Options"
                />
            </x-slot:actions>
        </tk:item>
    @endforeach
</tk:item.group>
```

The `icon` slot takes any content, such as an avatar: one row per member, with their initials, name, role and an options button.

## Props

### `tk:item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `icon` | string \| slot | `null` | An icon name, or any content (an avatar, an image), at the start. |
| `title` | string \| slot | `null` | The title, translated, one size below `size`. |
| `description` | string \| slot \| array | `null` | Muted text under the title, translated. An array renders as a list (`list:` prefix). |
| `actions` | slot | `null` | Buttons, a switch, a badge, hours or a date at the end of the row. |
| `href` | string | `null` | Makes the row a link: the title becomes the link and covers the row. Needs a `title`. |
| `route` | string | `null` | A route name used for `href`, with `parameters`. |
| `parameters` | array | `null` | The parameters of `route`. |
| `navigate` | bool | `null` | `false` leaves out `wire:navigate`, which internal links get by default. |
| `external` | bool | `null` | Opens the link in a new tab, without `wire:navigate`. |
| `current` | bool \| string | `null` | Sets `aria-current` on the link; left out, it is detected from the URL. `exact` and `matchQuery` adjust the detection, as on a [Link](link.md#props). |
| `action` | string | `null` | Makes the row a button that runs this Livewire method, as `wire:click` written on the item does: the title becomes the button and covers the row. Needs a `title`. |
| `confirm` | bool \| string \| array | `null` | Asks before following the link or running the action, as on a [Button](button.md#livewire-actions-and-forms). |
| `read` | bool \| string \| DateTimeInterface \| null | `null` | The row's read state. `null`: none. `false`: unread, with an accent-colored dot at the end of the row, after the actions. `true`: read, with a lighter title. A date (a `DateTimeInterface` or a string Carbon can parse, such as a notification's `read_at`): read, and screen readers also hear when. Any other value, such as a number, marks it read without a time. For a notification, `:read="$notification->read_at ?? false"`. |
| `readAction` | string | `null` | On an unread row, a Livewire method run by a "Mark as read" button that takes the dot's place when the row is hovered or has focus (always shown on touch screens), such as `read-action="markAsRead(1)"` on a row whose own action opens the notification. |
| `key` | string \| int | `null` | Identifies the row in a sortable group: only a row with a key gets a grip and moves, and the order holds the keys. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Inherited from the group. |

`target`, `rel`, `download` and `wire:navigate` (with its modifiers, such as `wire:navigate.hover`) written on the item go to the link too.

### `tk:item.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `size` | string | `md` | Passed to every item. |
| `sortable` | bool | `false` | Lets the user reorder the rows that have a `key`, by dragging their grip or with the keyboard. |
| `name` | string | `null` | In a sortable group, sends the order in a form as one `name[]` input per key; see [In a form](#in-a-form). |
| `empty` | string \| slot \| false | `No records found` | With no rows: the title of the [empty state](empty.md) shown instead, or a slot that replaces it. `false` renders nothing. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:item` | default | Content under the description. |
| `tk:item` | `actions` | Content at the end of the row. |
| `tk:item.group` | default | The items. |
| `tk:item.group` | `empty` | Replaces the empty state when there are no items. |

`wire:model` and `x-model` (with their modifiers) on a sortable group bind the order: the array of the rows' keys, as strings, set after each move. The rows are not redrawn from the property: render them from it, as in the example, so a change on the server reorders them.

## Events

Dispatched on the group's element; they don't bubble.

| Event | Detail | When |
|-------|--------|------|
| `sorted` | `{ item, position, order }`: the key of the row moved, its new index from 0 among the rows shown and the keys in their new order (the model's hidden keys included, in their places) | The user dropped a row in a new place, by dragging or with the keyboard. |

With Alpine:

```blade
<div x-data="{ moved: null }">
    <tk:item.group
        sortable
        x-on:sorted="moved = $event.detail.item + ' → ' + ($event.detail.position + 1)"
    >
        <tk:item
            key="a"
            title="First"
        />
        <tk:item
            key="b"
            title="Second"
        />
    </tk:item.group>
    <p x-text="moved"></p>
</div>
```

Calling a Livewire action: `x-on:sorted="$wire.reorder($event.detail.order)"`, as in [Reordering rows](#reordering-rows).

## Customization

Classes on `tk:item` go to the row and on `tk:item.group` to the box, and to the empty state's box when it shows instead. An item takes the prefixes of [Content](content.md#customization): `icon:`, `container:`, `title:` (the link or the button, on a linked row or a row with an action), `description:`, `list:` and `actions:`, plus `bullet:` for the dot of an unread item (`bullet:class="bg-red-500"`), `read:` for its "Mark as read" button and `handle:` for the grip of a sortable row. A group takes `field:` for the hidden input that holds a sortable group's order and `empty:` for the [`tk:empty`](empty.md) shown with no rows (`empty:icon="mdi:check-all"`).

```blade
<tk:item.group class="bg-white dark:bg-zinc-900">
    <tk:item
        title="Notifications"
        title:level="2"
    />
</tk:item.group>
```

## Accessibility

The rows are plain blocks read in order. The title is not a heading unless `title:level` makes it one, as for a settings page with a heading per row.

On a linked row the title is the link, so screen readers announce it by the title alone, and its focus ring is drawn around the whole row. The link covers the row with a pseudo-element, so a click anywhere on it follows the link; links, buttons and form controls in `actions` sit above it and keep their own click, but give a row one destination and keep other actions out of it when you can. Since the link covers the row, dragging over its text follows the link instead of selecting the text: put text people need to copy in a row without `href`.

A row with an action works the same with a `<button type="button">`: screen readers announce a button named by the title, the keyboard reaches it with Tab and runs it with Enter or Space, and the focus ring is drawn around the whole row. Controls in `actions` keep their own click and don't run the row's action. Without a `title`, `wire:click` stays on the row's `<div>`, which the keyboard can't reach: give the row a title.

The dot of an unread item is hidden from screen readers, which read "(unread)" after the row's text instead; a row read at a known date reads "(read 2 hours ago)". On a linked row or a row with an action, the title's link or button points at that text with `aria-describedby`, so a screen reader that reaches it with Tab announces the state after the title. The "Mark as read" button of `read-action` is named by its tooltip and sits above the row's link or action, so it doesn't follow or run them; it also stops its click, so on a row without a title, whose `wire:click` stays on the row, it doesn't run the row's action too.

In a sortable group, the grip is a button named "Move" and the row's title ("Move Write the draft"), with a description of the keys. Space or Enter grabs the row (the button is then pressed, `aria-pressed="true"`), the arrows move it and Space or Enter drops it; Escape puts it back where it was, and moving the focus away drops it. Each step is announced in a live region: the row grabbed and its position ("Publish grabbed, position 3 of 3"), each move ("moved to position 2 of 3"), the drop or the cancel. Alt with Arrow Up or Arrow Down moves the row at once, without grabbing it. A Livewire update while a row is grabbed (a `wire:poll`, another field) doesn't drop it: when the server's order is the one the grab started from, the row stays grabbed where it was moved to; when the server changed the order, the grab is cancelled and announced, without sending anything.

| Key (on the grip) | Action |
|-------------------|--------|
| Space, Enter | Grabs the row; on a grabbed row, drops it. |
| Arrow Up / Arrow Down | Moves the grabbed row up / down. |
| Escape | Puts the grabbed row back and releases it. |
| Alt + Arrow Up / Alt + Arrow Down | Moves the row up / down at once. |

A dragged row's neighbors slide out of its way in 150ms, unless the user asked for reduced motion (`prefers-reduced-motion: reduce`).

## Related

- [Content](content.md): the same parts with no padding or border.
- [Card](card.md): a box with a header, body and footer.
- [Data list](data-list.md): label and value pairs.
- [Kanban](kanban.md): cards dragged within and between columns.
