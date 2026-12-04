# Item

A row with an icon, a title, a description and actions, for settings and account pages and lists of things to manage. `tk:item.group` lays several on one surface, divided by lines.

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

## Props

### `tk:item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `icon` | string \| slot | `null` | An icon name, or any content (an avatar, an image), at the start. |
| `title` | string \| slot | `null` | The title, translated, one size below `size`. |
| `description` | string \| slot \| array | `null` | Muted text under the title, translated. An array renders as a list (`list:` prefix). |
| `actions` | slot | `null` | Buttons, a switch or a badge at the end of the row. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Inherited from the group. |

### `tk:item.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `size` | string | `md` | Passed to every item. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:item` | default | Content under the description. |
| `tk:item` | `actions` | Content at the end of the row. |
| `tk:item.group` | default | The items. |

## Customization

Classes on `tk:item` go to the row and on `tk:item.group` to the box. An item takes the prefixes of [Content](content.md#customization): `icon:`, `container:`, `title:`, `description:`, `list:` and `actions:`.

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

## Related

- [Content](content.md): the same parts with no padding or border.
- [Card](card.md): a box with a header, body and footer.
- [Data list](data-list.md): label and value pairs.
