# Tree

A hierarchical list whose branches expand and collapse, for nested data such as folders, categories or groups of permissions. It can select one item, or check items with checkboxes that follow their branch. For a flat list of choices use a [listbox](listbox.md).

```
tk:tree
└── tk:tree.item
    └── tk:tree.item ...
```

## Usage

```blade
<tk:tree label="Files">
    <tk:tree.item
        label="Documents"
        icon="mdi:folder-outline"
        expanded
    >
        <tk:tree.item
            label="Invoices"
            icon="mdi:file-outline"
        />
        <tk:tree.item
            label="Contracts"
            icon="mdi:file-outline"
        />
    </tk:tree.item>
    <tk:tree.item
        label="Pictures"
        icon="mdi:folder-outline"
    >
        <tk:tree.item label="Beach.jpg" />
    </tk:tree.item>
</tk:tree>
```

Under the label "Files", Documents starts open, showing its two children, and Pictures closed. Each branch has a chevron that turns down when it opens; a leaf has none. A click on a branch, or Enter on it, opens or closes it, and the arrow keys move between the visible items.

### Permissions with checkboxes

```blade
<tk:tree
    wire:model.live="permissions"
    checkable
    :items="$groups"
/>
```

```php live
public array $permissions = ['users.view'];

public array $groups = [
    ['id' => 'users', 'label' => 'Users', 'children' => [
        ['id' => 'users.view', 'label' => 'View users'],
        ['id' => 'users.edit', 'label' => 'Edit users'],
        ['id' => 'users.delete', 'label' => 'Delete users', 'disabled' => true],
    ]],
    ['id' => 'reports', 'label' => 'Reports', 'children' => [
        ['id' => 'reports.sales', 'label' => 'Sales', 'children' => [
            ['id' => 'reports.sales.view', 'label' => 'View sales'],
            ['id' => 'reports.sales.export', 'label' => 'Export sales'],
        ]],
    ]],
    ['id' => 'settings', 'label' => 'Settings'],
];
```

Each item has a checkbox. Users starts half-checked (a dash), since only View users is in `$permissions`. Checking Reports, with a click or Space, checks the two sales permissions under it and sets `$permissions` to `['users.view', 'reports.sales.view', 'reports.sales.export']`: the value holds only the leaves, never the groups. Checking Users checks View users and Edit users but not the disabled Delete users, so Users stays half-checked. The tree is labelled after the property ("Permissions").

### Selecting one item

```blade
<tk:tree
    label="Folders"
    wire:model.live="folder"
    selectable
>
    <tk:tree.item
        value="docs"
        label="Documents"
    >
        <tk:tree.item
            value="invoices"
            label="Invoices"
        />
        <tk:tree.item
            value="contracts"
            label="Contracts"
        />
    </tk:tree.item>
    <tk:tree.item
        value="pictures"
        label="Pictures"
    />
</tk:tree>
```

```php live
public ?string $folder = 'contracts';
```

Contracts starts highlighted, and Documents open to show it. A click on Pictures, or Enter or Space on it, highlights it and sets `$folder` to `'pictures'`. With `selectable`, a click on a branch selects it: its chevron opens it.

### Rendering from data

```blade
<tk:tree
    label="Categories"
    persist="categories"
>
    @foreach ($categories as $category)
        <tk:tree.item
            :value="$category['id']"
            :label="TALLKit::untranslated($category['name'])"
            wire:key="category-{{ $category['id'] }}"
        >
            @foreach ($category['children'] as $child)
                <tk:tree.item
                    :value="$child['id']"
                    :label="TALLKit::untranslated($child['name'])"
                    wire:key="category-{{ $child['id'] }}"
                />
            @endforeach
        </tk:tree.item>
    @endforeach
</tk:tree>
```

```php live
public array $categories = [
    ['id' => 1, 'name' => 'Electronics', 'children' => [['id' => 2, 'name' => 'Phones'], ['id' => 3, 'name' => 'Laptops']]],
    ['id' => 4, 'name' => 'Books', 'children' => [['id' => 5, 'name' => 'Fiction']]],
];
```

The same tree written with `@foreach` instead of `items`. Labels are translated like any component text, so names read from the database go in `TALLKit::untranslated()`, which shows them as written; in `items`, the same goes for each `label` (`'label' => TALLKit::untranslated($category->name)`). With `persist`, the branches the user opens are kept in the browser under that key and open again on the next visit.

### In a form

```blade
<form>
    <tk:tree
        name="roles"
        checkable
        :value="['editor']"
        :items="[
            ['id' => 'admin', 'label' => 'Admin'],
            ['id' => 'staff', 'label' => 'Staff', 'children' => [
                ['id' => 'editor', 'label' => 'Editor'],
                ['id' => 'viewer', 'label' => 'Viewer'],
            ]],
        ]"
    />
</form>
```

Outside Livewire, a checkable tree with a `name` posts one `roles[]` field per checked leaf (`roles[]=editor`), and a selectable one posts `name` with the selected value. After a failed validation, the old input checks the items again.

## Props

### `tk:tree`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `items` | array | `null` | The items, each an array with `id` (or `value`), `label`, and optionally `icon`, `disabled`, `expanded` and `children` (more items). Rendered after the slot. |
| `checkable` | bool | `false` | Gives each item a checkbox. Checking a branch checks the enabled leaves under it; a branch is checked when all its leaves are, half-checked when some are. The value is the array of checked leaf values. |
| `selectable` | bool | `false` | Lets the user select one item; the value is its value. Ignored with `checkable`. |
| `value` | string \| array | `null` | The initial value without `wire:model`: the selected value, or the checked leaves (an array or a comma list). |
| `name` | string | `null` | The form field. A checkable tree posts `name[]` once per checked leaf. |
| `label` | string \| bool | from `name` | The visible label above the tree, translated, which names the tree for screen readers. Without it, the headline of the `name` or `wire:model` property (`permissions` → "Permissions"). `false` hides it: the tree is then named by `aria-label`, else by that headline. |
| `expanded` | bool | `false` | Opens every branch on load. |
| `persist` | string | `null` | A key to keep the open branches in the browser. The stored state wins over `expanded` and the items' own `expanded`. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the font size, row padding and indentation, inherited by the items. |
| `id` | string | from `name` | The `id` of the `role="tree"` list. |

Also accepts the [field props](../guides/shared-props.md#field-props) (`description`, `help`, `invalid`, `bag`, `show-error`...). A validation error on the field or on one of its items (`permissions` or `permissions.0`) is shown under the tree and marks the `role="tree"` list `aria-invalid`, so a [form](form.md) moves focus to the tree's current item.

`wire:model` and `x-model` (with their modifiers) bind the value: an array of leaf values with `checkable`, one value (or `null`) with `selectable`. Values are strings: `[1, 2]` from Livewire becomes `['1', '2']` after the first change. A tree that is neither checkable nor selectable has no value.

### `tk:tree.item`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `value` | string \| int | the label | Identifies the item in the value and in the events. |
| `label` | string \| slot | `null` | The item text, translated. |
| `icon` | string | `null` | An icon before the label. |
| `disabled` | bool | `false` | The item and the items under it can't be selected or checked; they can still be focused and opened. |
| `expanded` | bool | `false` | Opens the branch on load. |
| `items` | array | `null` | Child items, in the same shape as the tree's `items`, rendered after the slot. |

`size` and `checkable` are inherited from the tree.

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:tree` | default | The top-level items. |
| `tk:tree.item` | default | The child items. An item with no children is a leaf: no chevron, no group. |
| `tk:tree.item` | `label` | The item text, in place of the `label` prop. |

## Events

Events are dispatched on the tree's root element and do not bubble: listen on the `tk:tree` tag.

| Event | Detail | When |
|-------|--------|------|
| `toggled` | `{ value, expanded }` | The user opened or closed a branch (not on load nor through `expanded`/`persist`). |
| `selected` | `{ value }` | The user selected an item in a selectable tree. |
| `checked` | `{ value }`, the checked leaves | The user checked or unchecked an item in a checkable tree. |

With Alpine:

```blade
<div x-data="{ opened: null }">
    <tk:tree
        label="Files"
        x-on:toggled="opened = $event.detail.expanded ? $event.detail.value : null"
    >
        <tk:tree.item label="Documents">
            <tk:tree.item label="Invoices" />
        </tk:tree.item>
    </tk:tree>
    <p x-text="opened"></p>
</div>
```

Calling a Livewire action:

```blade
<tk:tree
    selectable
    x-on:selected="$wire.open($event.detail.value)"
>
    <tk:tree.item
        value="docs"
        label="Documents"
    />
</tk:tree>
```

## Customization

Classes and attributes on `tk:tree` go to its root `<div>`, and on `tk:tree.item` to its `<li role="treeitem">`. `aria-label`, `aria-labelledby` and `aria-describedby` on the tree go to the `role="tree"` list; `aria-label` or `aria-labelledby` replaces the visible label as its name. The label, description, help and error take the prefixes of the [field props](../guides/shared-props.md#field-props) (`label:`, `description:`, `help:`, `error:`), except `field:`, which goes to the hidden input. To reach an inner element, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `tree:` | `tk:tree` | The `<ul role="tree">`. |
| `item:` | `tk:tree` | Each top-level item rendered from `items`. |
| `field:` | `tk:tree` | The hidden input that holds the value. |
| `row:` | `tk:tree.item` | The row with the chevron, the checkbox and the label. |
| `label:` | `tk:tree.item` | The label. |
| `group:` | `tk:tree.item` | The `<ul role="group">` of its children. |

The item states (hover, focus, selected, checked, half-checked, disabled) are styled once in the package stylesheet, on the `data-tallkit-tree-*` attributes and in the `components` layer, so a class written with `row:class` overrides them.

```blade
<tk:tree
    label="Files"
    class="max-h-96 w-64 overflow-y-auto"
>
    <tk:tree.item
        label="Documents"
        label:class="font-semibold"
    >
        <tk:tree.item label="Invoices" />
    </tk:tree.item>
</tk:tree>
```

## Accessibility

Follows the WAI-ARIA [tree view pattern](https://www.w3.org/WAI/ARIA/apg/patterns/treeview/). The list has `role="tree"`, is named by the visible label (`aria-labelledby`) and described by the description, help and error (`aria-describedby`); each item is a `role="treeitem"` with `aria-expanded` on branches, `aria-selected` in a selectable tree, `aria-checked` (`true`, `false` or `mixed`) in a checkable one and `aria-disabled` when disabled; children sit in a `role="group"` list, so screen readers announce each item's level and its position among its siblings. The chevron and the checkbox are drawn for sight only. One item is in the tab order at a time (roving tabindex): the selected one, else the first checked, else the first, and then the last one focused. A click on the label focuses that item, as a label click focuses other fields' controls.

| Key | Action |
|-----|--------|
| Arrow Down / Arrow Up | Moves to the next / previous visible item. |
| Arrow Right | Opens a closed branch; on an open one, moves to its first child (Arrow Left in right-to-left pages). |
| Arrow Left | Closes an open branch; otherwise moves to the parent (Arrow Right in right-to-left pages). |
| Home / End | Moves to the first / last visible item. |
| Enter, Space | Checks or unchecks the item in a checkable tree, selects it in a selectable one, and otherwise opens or closes a branch. |
| `*` | Opens every branch at the level of the focused item. |
| A letter | Moves to the next visible item whose label starts with the letters typed in quick succession; the same letter again moves on to the next one. |

## Behavior notes

- Only leaves are stored when `checkable`: a branch's state is worked out from its leaves, so a permission list or a category list saved in the database never holds a group that half its children contradict. A branch with no children is a leaf and is stored.
- A disabled leaf keeps its state: checking its branch leaves it as it was, so the branch stays half-checked when the disabled leaf is unchecked.
- Opening, closing, checking and selecting survive a Livewire update: the items keep the state the user gave them, and items the update adds get their checked state from the value.
- On load, a selectable tree opens the branches above the selected item. A selection changed later through `wire:model` doesn't open them.
- `value` on the tree and `expanded` on the items only set the first render. With `wire:model`, the property wins over `value`.
- For large trees, bind with `wire:model` rather than `wire:model.live`: with `.live`, every check sends a request that renders the whole tree again (about 1 MB for 500 items read from a property), while `wire:model` sends the value with the next action.

## Related

- [Listbox](listbox.md): a flat list of options to choose from.
- [Accordion](accordion.md): sections of content that open and close, with no hierarchy or selection.
- [Checkbox](checkbox.md): a checkbox group and a check-all box, for a flat list of options.
