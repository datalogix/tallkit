# Menu

A list of actions in a floating panel, with keyboard navigation, submenus, groups with headings, and checkable items. It is the panel a [`tk:dropdown`](dropdown.md) or a [`tk:context`](context.md) opens; the account menu and `tk:button.menu` use it too.

```
tk:dropdown
├── trigger
└── tk:menu
    ├── tk:menu.item
    ├── tk:menu.separator
    ├── tk:menu.group
    │   ├── tk:menu.heading
    │   └── tk:menu.item ...
    ├── tk:menu.submenu
    │   └── tk:menu.item ...
    ├── tk:menu.radio.group
    │   └── tk:menu.radio ...
    └── tk:menu.checkbox.group
        └── tk:menu.checkbox ...
```

## Usage

```blade
<tk:dropdown>
    <tk:dropdown.button label="Actions" />

    <tk:menu>
        <tk:menu.item
            icon="mdi:pencil"
            wire:click="edit"
            kbd="E"
        >
            Edit
        </tk:menu.item>
        <tk:menu.item
            icon="mdi:content-copy"
            wire:click="duplicate"
        >
            Duplicate
        </tk:menu.item>
        <tk:menu.separator />
        <tk:menu.item
            icon="mdi:trash-can"
            variant="danger"
            wire:click="delete"
        >
            Delete
        </tk:menu.item>
    </tk:menu>
</tk:dropdown>
```

```php live
public ?string $lastAction = null;

public function edit(): void
{
    $this->lastAction = 'edit';
}

public function duplicate(): void
{
    $this->lastAction = 'duplicate';
}

public function delete(): void
{
    $this->lastAction = 'delete';
}
```

Three actions with icons, a line, and Delete in red when highlighted. Choosing an item runs its `wire:click` and closes the menu. Typing a letter jumps to the next item starting with it.

### From data

```blade
<tk:menu
    :items="[
        ['label' => 'Profile', 'href' => '/profile', 'icon' => 'mdi:account'],
        ['label' => 'Settings', 'href' => '/settings', 'icon' => 'mdi:cog'],
        null,
        ['label' => 'Sign out', 'action' => 'logout', 'icon' => 'mdi:logout'],
    ]"
/>
```

```php live
public bool $signedIn = true;

public function logout(): void
{
    $this->signedIn = false;
}
```

Each entry is an array of `tk:menu.item` props and attributes; an empty entry (`null`) is a separator, and `'separator' => true` adds one after an item. Items with `href` are links that navigate with `wire:navigate`.

### Groups and submenus

```blade
<tk:menu>
    <tk:menu.group label="Export">
        <tk:menu.item wire:click="export('csv')">CSV</tk:menu.item>
        <tk:menu.item wire:click="export('pdf')">PDF</tk:menu.item>
    </tk:menu.group>

    <tk:menu.submenu
        label="Move to"
        icon="mdi:folder-move"
    >
        @foreach ($folders as $folder)
            <tk:menu.item
                wire:click="move({{ $folder->id }})"
                wire:key="folder-{{ $folder->id }}"
            >
                {{ $folder->name }}
            </tk:menu.item>
        @endforeach
    </tk:menu.submenu>
</tk:menu>
```

```php live
public array $folderList = [
    ['id' => 1, 'name' => 'Inbox'],
    ['id' => 2, 'name' => 'Invoices'],
    ['id' => 3, 'name' => 'Archive'],
];

public ?string $exportedAs = null;

public ?int $movedTo = null;

public function with(): array
{
    return ['folders' => collect($this->folderList)->map(fn (array $folder) => (object) $folder)];
}

public function export(string $format): void
{
    $this->exportedAs = $format;
}

public function move(int $id): void
{
    $this->movedTo = $id;
}
```

The group has a muted "Export" heading and lines around it. "Move to" opens a second menu beside it on hover, on click, or with Arrow Right.

### Checkable items bound to Livewire

```blade
<tk:menu>
    <tk:menu.radio.group
        label="Sort by"
        wire:model.live="sort"
        :items="['name' => 'Name', 'date' => 'Date']"
    />
    <tk:menu.checkbox.group
        label="Columns"
        wire:model.live="columns"
        :items="['email' => 'Email', 'phone' => 'Phone']"
        keep-open
    />
</tk:menu>
```

```php live
public string $sort = 'name';

public array $columns = ['email'];
```

A check mark shows next to the chosen sort and next to each visible column. Choosing Date sets `$sort` to `'date'` and closes the menu; with `keep-open`, the column items stay open while toggled, and `$columns` becomes, e.g., `['email', 'phone']`.

### In place

```blade
<tk:menu class="w-60">
    <tk:menu.item icon="mdi:account-outline">Profile</tk:menu.item>
    <tk:menu.item
        icon="mdi:bell-outline"
        badge="4"
    >
        Notifications
    </tk:menu.item>
    <tk:menu.item suffix="Pro">Billing</tk:menu.item>
    <tk:menu.item
        icon="mdi:lock-outline"
        disabled
    >
        Security
    </tk:menu.item>
</tk:menu>
```

A `tk:menu` outside a dropdown is shown in place, as a plain list of actions. Billing has no icon but keeps the space of one, so the labels line up; Security is disabled and skipped by the keyboard.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg'] as $size)
    <tk:dropdown>
        <tk:dropdown.button
            :label="'Size '.$size"
            :$size
        />

        <tk:menu
            :$size
            :items="[
                ['label' => 'Rename', 'icon' => 'mdi:pencil'],
                ['label' => 'Share', 'icon' => 'mdi:share-variant-outline'],
                null,
                ['label' => 'Delete', 'icon' => 'mdi:trash-can-outline', 'variant' => 'danger'],
            ]"
        />
    </tk:dropdown>
@endforeach
```

`size` sets the size of the menu, and its items inherit it: the text, the icons and the padding grow from `xs` to `lg`.

### Checkboxes and radios

```blade
<tk:menu
    class="w-56"
    keep-open
>
    <tk:menu.heading label="Canvas" />
    <tk:menu.checkbox checked>Show grid</tk:menu.checkbox>
    <tk:menu.checkbox>Show rulers</tk:menu.checkbox>
</tk:menu>

<tk:menu
    class="w-56"
    keep-open
>
    <tk:menu.heading label="Theme" />
    <tk:menu.radio.group value="system">
        <tk:menu.radio
            value="light"
            icon-on="mdi:white-balance-sunny"
            icon-off="mdi:circle-small"
        >
            Light
        </tk:menu.radio>
        <tk:menu.radio
            value="dark"
            icon-on="mdi:weather-night"
            icon-off="mdi:circle-small"
        >
            Dark
        </tk:menu.radio>
        <tk:menu.radio
            value="system"
            icon-on="mdi:monitor"
            icon-off="mdi:circle-small"
        >
            System
        </tk:menu.radio>
    </tk:menu.radio.group>
</tk:menu>
```

`tk:menu.checkbox` and `tk:menu.radio` also work without Livewire: `checked` and the group's `value` set the initial state, and clicking toggles it in the browser. `icon-on` and `icon-off` replace the check mark, so each theme shows its own icon when chosen and a small dot otherwise. `tk:menu.heading` adds a muted heading.

### Prepend and append

```blade
<tk:menu class="w-64">
    <x-slot:prepend>
        <div class="flex items-center gap-2 px-2 py-1.5">
            <tk:avatar
                name="Maria Silva"
                size="sm"
            />
            <div class="grid text-sm">
                <span class="font-medium">Maria Silva</span>
                <span class="text-xs text-zinc-500 dark:text-zinc-300">maria@example.com</span>
            </div>
        </div>
    </x-slot:prepend>

    <tk:menu.separator />
    <tk:menu.item icon="mdi:account-outline">Profile</tk:menu.item>
    <tk:menu.item icon="mdi:logout">Sign out</tk:menu.item>

    <x-slot:append>
        <p class="px-2 py-1.5 text-xs text-zinc-500 dark:text-zinc-300">Version 2.4.0</p>
    </x-slot:append>
</tk:menu>
```

The `prepend` and `append` slots add content before and after the items: here the signed-in user at the top and the app's version at the bottom. They are not items, so the keyboard skips them, and they sit outside the `role="menu"` element: with either slot, the items are wrapped in their own `div` with that role (and the `aria-label` or `aria-labelledby` written on the tag), so a screen reader does not read the extra content as part of the menu.

## Props

### `tk:menu`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array | `null` | Items rendered before the slot. Each is an array of `tk:menu.item` props; `null` is a separator. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Inherited by the items. |
| `keepOpen` | bool | `false` | Keeps the menu open when an item is chosen. |
| `animation` | string | scale | How the menu appears. See [Dropdown](dropdown.md#props), which passes it down. |

### `tk:menu.item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `variant` | string | `null` | `danger` highlights the item in red, and asks a `confirm` with a red Confirm. |
| `keepOpen` | bool | `false` | Keeps the menu open when this item is chosen. |
| `confirm` | bool \| string \| array | `null` | Asks before the item's action or link, as on [Button](button.md#livewire-actions-and-forms): `<tk:menu.item variant="danger" action="archive" confirm="Archive the project?">`. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`label`, `icon`, `badge`, `kbd`, `suffix`...) and the link and action props of [Element](element.md#props) (`href`, `route`, `action`, `disabled`...).

### `tk:menu.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The heading of the group, which also names it. |

### `tk:menu.submenu`

Takes the props of `tk:menu.item` (`label`, `icon`...) for its row, and `keepOpen` and `animation` for the menu it opens.

### `tk:menu.radio.group` and `tk:menu.checkbox.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array | `null` | The options: `value => label`, a list of labels (the label is the value), or arrays of item props with `value`. |
| `value` | mixed | `null` | The initial value: one value for radios, an array for checkboxes. |
| `label` | string | `null` | The heading of the group. |
| `keepOpen` | bool | `false` | Keeps the menu open while items are toggled. |

`wire:model` and `x-model` bind the value: the chosen value for radios, an array of values for checkboxes.

### `tk:menu.radio` and `tk:menu.checkbox`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `checked` | bool | `false` | The initial state, outside a group. |
| `iconOn` | string | `mdi:check` | The icon shown when checked. |
| `iconOff` | string | `null` | The icon shown when unchecked. |

Inside a group, the item's `value` attribute is compared with the group's value. Also accepts the element props.

### `tk:menu.heading` and `tk:menu.separator`

A muted heading (`label` and the element props), and a line, with an optional `label` in the middle.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:menu` | default | The items. |
| `tk:menu` | `prepend`, `append` | Content before and after everything else. |
| `tk:menu.item`, `tk:menu.radio`, `tk:menu.checkbox` | default | The item text, in place of `label`. |
| `tk:menu.group`, `tk:menu.submenu`, the choice groups | default | The items inside. |

## Events

`tk:menu.submenu` dispatches these on the element around the item and its menu (the `container:` prefix); they do not bubble.

| Tag | Event | Detail | When |
|-----|-------|--------|------|
| `tk:menu.submenu` | `opened` | | The submenu opened. |
| `tk:menu.submenu` | `closed` | | The submenu closed. |

## Customization

Classes and attributes on `tk:menu` go to the panel's content box. On the items, they go to the item element, and the parts take the prefixes of the element props.

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:menu` | The outer `popover` element around the panel's content box. |
| `item:` | `tk:menu`, choice groups | Each item rendered from `items`. A value set in the item itself wins; classes are added. |
| `separator:` | `tk:menu` | Each separator rendered from `items`. |
| `heading:`, `separator-top:`, `separator-bottom:` | `tk:menu.group` | The heading and the lines around the group. |
| `menu:`, `container:` | `tk:menu.submenu` | The menu it opens, and the element around both. |
| `icon-on:`, `icon-off:` | `tk:menu.radio`, `tk:menu.checkbox` | The checked and unchecked icons. |
| `container:` | `tk:menu.separator` | The element around the line. |

```blade
<tk:menu
    class="min-w-56"
    :items="$items"
    item:class="font-normal"
/>
```

## Accessibility

Follows the WAI-ARIA menu pattern: `role="menu"`, items with `role="menuitem"`, `menuitemradio` or `menuitemcheckbox` with `aria-checked`, groups with `role="group"` named by their heading. Only one item is in the tab order at a time. Inside a dropdown, the menu is named by the button that opens it, and a submenu by its item (`aria-labelledby`), unless you give it an `aria-label` or `aria-labelledby`.

| Key | Action |
|-----|--------|
| Arrow Down / Arrow Up | Moves to the next / previous item, wrapping around and skipping disabled ones. |
| Home / End | Moves to the first / last item; in a text field inside the menu, moves the cursor instead. |
| A letter | Moves to the next item starting with it. |
| Enter, Space | Chooses the focused item; on a submenu item, opens the submenu. |
| Arrow Right | On a submenu item, opens it and focuses its first item (Arrow Left on right-to-left pages). |
| Arrow Left | In a submenu, closes it and returns to its item (Arrow Right on right-to-left pages). |
| Escape | Closes the innermost open menu (a submenu first) and returns focus to the item or button that opened it. |

## Behavior notes

- Separators at the start or end of the menu, and two in a row, are hidden, so a list built from data can add them freely.
- When any item has an icon, the items without one get an empty space of the same width, so the labels line up.
- A `tk:menu` outside a dropdown or context is shown in place, as a plain list of actions, also inside a sidebar or an accordion.
- Hovering or clicking a submenu item opens it; it closes shortly after the pointer leaves both the item and the submenu, with Arrow Left or with Escape.

## Related

- [Dropdown](dropdown.md): opens the menu from a button.
- [Context](context.md): opens it with a right-click.
- [Button](button.md): `tk:button.menu`, a "more options" button with a menu.
- [Listbox](listbox.md): a list of options to search and pick from.
