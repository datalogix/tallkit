# Dropdown

A button that opens a floating panel next to it: a menu of actions, or a popover with any content. Use it for actions that do not need to be on screen all the time, such as the options of a row or of a page header.

```
tk:dropdown
├── trigger (first element, usually tk:dropdown.button)
└── tk:menu or tk:popover (last element)
```

The first element inside `tk:dropdown` is the trigger and the last one is the panel that opens. `tk:dropdown.button` is a `tk:button` with a chevron that turns while the panel is open; any focusable element works as the trigger.

## Usage

```blade
<tk:dropdown>
    <tk:dropdown.button label="Options" />

    <tk:menu>
        <tk:menu.item
            icon="mdi:pencil"
            wire:click="edit"
        >
            Edit
        </tk:menu.item>
        <tk:menu.item
            icon="mdi:content-copy"
            wire:click="duplicate"
        >
            Duplicate
        </tk:menu.item>
        <tk:menu.item
            icon="mdi:trash-can"
            wire:click="delete"
        >
            Delete
        </tk:menu.item>
    </tk:menu>
</tk:dropdown>
```

```php live
public bool $editing = false;

public int $copies = 0;

public bool $deleted = false;

public function edit(): void
{
    $this->editing = true;
}

public function duplicate(): void
{
    $this->copies++;
}

public function delete(): void
{
    $this->deleted = true;
}
```

An "Options" button with a chevron. Clicking it opens the menu under the button, aligned to its start edge, and the chevron turns upside down. Clicking an item runs its `wire:click` and closes the menu; a click outside, Escape, or Tab out of the menu also closes it.

### Opening on hover

```blade
<tk:dropdown
    open="hover"
    position="bottom"
    align="end"
>
    <tk:dropdown.button
        label="Account"
        variant="ghost"
    />

    <tk:menu>
        <tk:menu.item href="/profile">Profile</tk:menu.item>
        <tk:menu.item href="/billing">Billing</tk:menu.item>
    </tk:menu>
</tk:dropdown>
```

The menu opens while the pointer is over the button or over the menu, aligned to the button's end edge, and closes shortly after the pointer leaves both. Focusing the button with the keyboard also opens it. On touch screens, where there is no hover, it opens on tap like the default.

### Any content in the panel

```blade
<tk:dropdown align="end">
    <tk:dropdown.button
        label="Filters"
        icon="mdi:filter"
    />

    <tk:popover
        keep-open
        class="w-64 p-4"
    >
        <tk:checkbox
            wire:model.live="onlyActive"
            label="Only active"
        />
        <tk:select
            wire:model.live="sort"
            label="Sort by"
            :options="['name' => 'Name', 'date' => 'Date']"
        />
    </tk:popover>
</tk:dropdown>
```

```php live
public bool $onlyActive = false;

public string $sort = 'name';
```

A panel with a checkbox and a select. `keep-open` keeps it open while the user works inside it; without it, the first click inside closes the panel. A click outside or Escape closes it.

### A trigger of your own

```blade
<tk:dropdown
    position="top"
    align="start"
>
    <tk:avatar
        name="Maria Silva"
        as="button"
    />

    <tk:menu>
        <tk:menu.item wire:click="logout">Sign out</tk:menu.item>
    </tk:menu>
</tk:dropdown>
```

```php live
public bool $signedIn = true;

public function logout(): void
{
    $this->signedIn = false;
}
```

The avatar opens the menu above it. The avatar renders a button, so it gets `aria-haspopup`, `aria-expanded` and `aria-controls` from the dropdown; a trigger that is not a link, button, `select` or an element with a role gets only `aria-controls`. "Sign out" calls `logout()`, which sets `$signedIn` to `false`.

### Position and align

```blade
@foreach (['top', 'bottom', 'start', 'end'] as $position)
    <tk:dropdown
        :$position
        align="center"
    >
        <tk:dropdown.button :label="ucfirst($position)" />

        <tk:menu>
            <tk:menu.item href="/profile">Profile</tk:menu.item>
            <tk:menu.item href="/settings">Settings</tk:menu.item>
        </tk:menu>
    </tk:dropdown>
@endforeach
```

Four buttons, each opening its menu on the side it names, centered on the button. `start` and `end` follow the text direction. When there is no room on that side, the panel flips to the other one.

### Button arrow and animation

```blade
<tk:dropdown animation="fade">
    <tk:dropdown.button
        label="Sort"
        arrow="mdi:unfold-more-horizontal"
        :animate="false"
    />

    <tk:menu>
        <tk:menu.item>Newest</tk:menu.item>
        <tk:menu.item>Oldest</tk:menu.item>
    </tk:menu>
</tk:dropdown>

<tk:dropdown animation="slide-down">
    <tk:dropdown.button
        label="Export"
        variant="primary"
        icon="mdi:download"
    />

    <tk:menu>
        <tk:menu.item icon="mdi:file-delimited-outline">CSV</tk:menu.item>
        <tk:menu.item icon="mdi:file-excel-outline">Excel</tk:menu.item>
        <tk:menu.item icon="mdi:file-pdf-box">PDF</tk:menu.item>
    </tk:menu>
</tk:dropdown>

<tk:dropdown animation="zoom">
    <tk:dropdown.button
        icon="mdi:dots-vertical"
        :arrow="false"
        variant="ghost"
        aria-label="More"
    />

    <tk:menu>
        <tk:menu.item>Archive</tk:menu.item>
        <tk:menu.item>Report</tk:menu.item>
    </tk:menu>
</tk:dropdown>
```

"Sort" has an up-down arrow that stays still, and its menu fades in. "Export" keeps the default chevron and its menu slides down. The third is an icon-only button with no arrow, named by `aria-label`, whose menu zooms in.

Without `animation`, the panel fades in while growing from 95% of its size, in 150ms with `ease-out`, and only `opacity` and `scale` change during it. `animation="none"` shows it at once.

### Rows from data

```blade
<div class="grid gap-2">
    @foreach ($customers as $customer)
        <div
            wire:key="customer-{{ $customer['id'] }}"
            class="flex items-center justify-between rounded-lg border border-zinc-200 px-3 py-2 dark:border-white/10"
        >
            <span class="text-sm">{{ $customer['name'] }}</span>

            <tk:dropdown align="end">
                <tk:dropdown.button
                    label="Actions"
                    size="sm"
                    variant="ghost"
                />

                <tk:menu>
                    <tk:menu.item
                        icon="mdi:email-outline"
                        wire:click="sendEmail({{ $customer['id'] }})"
                    >
                        Send email
                    </tk:menu.item>
                    <tk:menu.item
                        icon="mdi:block-helper"
                        wire:click="block({{ $customer['id'] }})"
                    >
                        Block
                    </tk:menu.item>
                </tk:menu>
            </tk:dropdown>
        </div>
    @endforeach
</div>
```

```php live
public array $customers = [
    ['id' => 1, 'name' => 'Ana Souza'],
    ['id' => 2, 'name' => 'Bruno Lima'],
    ['id' => 3, 'name' => 'Carla Mendes'],
];

public array $emailed = [];

public array $blocked = [];

public function sendEmail(int $id): void
{
    $this->emailed[] = $id;
}

public function block(int $id): void
{
    $this->blocked[] = $id;
}
```

One dropdown per row, each menu acting on its own customer: "Send email" on Bruno Lima calls `sendEmail(2)` and "Block" calls `block(2)`. The `wire:key` on each row keeps the right menu with the right customer when the list changes.

## Props

### `tk:dropdown`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `open` | string | `click` | What opens the panel: `click`, `hover`, or `context` (a right-click or long press; see [Context](context.md)). |
| `position` | string | `bottom` | Side of the trigger the panel opens on: `top`, `bottom`, `left`, `right`, or `start` / `end` (the side that follows the text direction). When there is no room, it flips to the other side. |
| `align` | string | `start` | How the panel lines up with the trigger: `start`, `center`, `end`, `left` or `right`. `start` and `end` follow the text direction. |
| `animation` | string | scale | How the panel appears: `fade`, `zoom`, `slide`, `slide-up`, `slide-down`, `slide-left`, `slide-right`, the last four also with `-full` (`slide-up-full`...), or `none`. By default it fades in with a small scale (from 95%, 150ms, `ease-out`, on `opacity` and `scale` only). Passed to the `tk:menu` or `tk:popover` inside. |

### `tk:dropdown.button`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `arrow` | string \| false | `mdi:chevron-down` | The icon after the label. `false` removes it. |
| `animate` | bool | `true` | Turns the arrow upside down while the panel is open. `false` keeps it still. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`label`, `icon`, `badge`...) and every `tk:button` attribute (`variant`, `size`...). It takes no slot content: the text goes in `label`.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:dropdown` | default | The trigger first and the panel last. |

## Events

Events are dispatched on the `tk:dropdown` element and do not bubble: listen on the tag itself.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:dropdown` | `opened` | | The panel opened. |
| `tk:dropdown` | `closed` | | The panel closed. |

With Alpine:

```blade
<div x-data="{ isOpen: false }">
    <tk:dropdown
        @opened="isOpen = true"
        @closed="isOpen = false"
    >
        <tk:dropdown.button label="Options" />
        <tk:menu><tk:menu.item>Edit</tk:menu.item></tk:menu>
    </tk:dropdown>
</div>
```

The tag already has its own `x-data`, so the state lives on a parent element, under a name other than `open`, which is the dropdown's method.

Calling a Livewire action:

```blade
<tk:dropdown @opened="$wire.loadNotifications()">
    <tk:dropdown.button label="Notifications" />
    <tk:menu><tk:menu.item>Loading...</tk:menu.item></tk:menu>
</tk:dropdown>
```

Dispatching `tallkit:open` or `tallkit:close` on the trigger opens or closes the panel from your own code.

## Customization

Classes and attributes on `tk:dropdown` go to its wrapper, an inline-flex `<div>`. The trigger and the panel are your own tags, so their classes and attributes are set on them directly.

```blade
<tk:dropdown class="ms-auto">
    <tk:dropdown.button
        label="Options"
        variant="ghost"
        arrow="mdi:chevron-up-down"
    />
    <tk:menu class="min-w-48">
        <tk:menu.item>Edit</tk:menu.item>
    </tk:menu>
</tk:dropdown>
```

## Accessibility

Follows the WAI-ARIA menu button pattern when the panel is a `tk:menu`. The trigger gets `aria-controls` pointing to the panel and `aria-expanded`, which follows the panel's state, plus `aria-haspopup` when the panel is a menu, listbox or dialog. A menu is named by its trigger (`aria-labelledby`, with an id given to the trigger when it has none), unless the `tk:menu` has an `aria-label` or `aria-labelledby` of its own; a submenu is named by its item. A panel with a plain form gets no `aria-haspopup`, so it is not announced as a menu.

| Key | Action |
|-----|--------|
| Enter, Space | Opens the menu and focuses its first item. |
| Arrow Down / Arrow Up | On the trigger, opens the menu and focuses the first / last item. With the menu already open (after a mouse click), moves focus into it. |
| Escape | Closes the panel and returns focus to the trigger, also when a tooltip inside it is open (the tooltip closes with it). |
| Tab | Leaving the trigger and the panel closes it. |

The keys inside the menu are those of [`tk:menu`](menu.md#accessibility).

## Behavior notes

- A mouse click opens a menu without moving focus into it; a click from the keyboard (Enter or Space) focuses the first item.
- Any click inside the panel closes it, which is what a menu wants. For a panel the user works in, set `keep-open` on the `tk:popover` (or on `tk:menu`), or `data-keep-open` on one element inside it to keep the panel open only for clicks there.
- The panel is a browser popover in the top layer, so `overflow: hidden` on a parent does not clip it, and it follows the trigger on scroll and resize.
- The panel stays hidden on opening until it is placed next to the trigger, so it never shows at the corner of the page first.
- The wrapper has `wire:ignore.self`: a Livewire update keeps the panel open and the trigger's ARIA attributes as they are.
- A panel inside a `tk:modal` closes when the modal closes, also when the modal is closed by code.
- When the trigger is a text field, a click opens the panel and leaves the focus in the field, so the user can keep typing; Arrow Down moves it into the panel.

## Related

- [Context](context.md): the same panel opened by a right-click or long press, placed at the pointer.
- [Button](button.md): `tk:button.menu` is a ready-made "more options" button with a menu.
- [Menu](menu.md): the list of actions placed inside the dropdown.
- [Popover](popover.md): the panel for content that is not a menu.
