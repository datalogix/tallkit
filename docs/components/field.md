# Field

The layout every form control is built on: label, description, the control, help text and validation error, stacked or side by side. The form tags (`tk:input`, `tk:select`, `tk:checkbox`...) already use it; write these tags yourself to give the same layout to a control of your own, or to join several controls into one group with attached prefix and suffix blocks.

```
tk:field.wrapper
├── tk:field.group
│   ├── tk:field.group.prefix
│   ├── (controls)
│   └── tk:field.group.suffix
└── tk:field.control

tk:field
```

`tk:field.wrapper` builds the whole field from props. `tk:field.control` adds icons, a spinner and other content beside the control, in one row. `tk:field.group` joins controls side by side. `tk:field` is only the grid that lays the parts out, for markup written by hand.

## Usage

```blade
<tk:field.wrapper
    id="color"
    name="color"
    label="Color"
    description="Used in the header"
    help="Any CSS color"
>
    <input
        id="color"
        name="color"
        type="color"
        aria-describedby="color-description color-help"
        data-tallkit-control
        class="h-10 w-20"
    />
</tk:field.wrapper>
```

"Color" over "Used in the header", then the color input, then "Any CSS color" under it in muted text. When `color` has a validation error, the message shows under everything in red. The label points to the control through `for`, and the description and help get the ids `color-description` and `color-help`, so pass the control's `id` to the wrapper: without it the label is not linked and the texts have no ids.

### Field control

```blade
<tk:field.wrapper
    id="order_lookup"
    label="Order lookup"
>
    <tk:field.control
        icon="mdi:magnify"
        kbd="/"
        class="h-10 items-center rounded-lg border border-zinc-200 bg-white shadow-xs focus-within:tallkit-focus-ring dark:border-white/10 dark:bg-white/5"
    >
        <input
            id="order_lookup"
            type="text"
            placeholder="Order number"
            class="w-full bg-transparent px-2 text-sm outline-none"
        />
    </tk:field.control>
</tk:field.wrapper>
```

A bordered box with a magnifier icon, the input and a `/` key hint at its end; `focus-within:tallkit-focus-ring` rings the box while the input has the focus, since the input itself has no outline. `tk:field.control` places `icon`, `icon-trailing`, `kbd` and `loading` around your own control, in one row whose box you style with `class`.

### Label extras

```blade
<tk:input
    name="vat_number"
    label="VAT number"
    badge="Optional"
    info="Required only for companies in the EU."
>
    <x-slot:labelAppend>
        <tk:link
            href="/help/vat-number"
            label="Where to find it?"
            class="ms-auto text-sm"
        />
    </x-slot:labelAppend>
</tk:input>
```

The field props add a `badge` and an `info` tooltip next to the label, and `labelAppend` puts content at its end: here a help link pushed to the right.

### A group of controls

```blade
<tk:field.group
    label="Search"
    description="Find a user by name or email"
>
    <tk:input
        name="q"
        :label="false"
        aria-label="Query"
    />
    <tk:button label="Go" />
</tk:field.group>
```

The input and the button are joined into one block, with only the outer corners rounded. Buttons, prefixes and suffixes in the group take the controls' border, shadow, focus ring and outer corners (those of the group's `size`), so the block reads as one field. The group has `role="group"`, named by "Search" and described by its description and help, so screen readers announce both when focus enters it.

### Several controls

```blade
<tk:field.group label="Quantity">
    <tk:select
        name="unit"
        :label="false"
        aria-label="Unit"
        :options="['kg' => 'kg', 'lb' => 'lb', 'oz' => 'oz']"
    />
    <tk:input
        name="quantity"
        type="number"
        :label="false"
        aria-label="Quantity"
        clearable
    />
    <tk:button
        icon="mdi:plus"
        label="Add"
    />
</tk:field.group>
```

A group joins any number of controls: here a select, an input and a button share one block. The input, with its clear button, fills the free width of the row.

### Attached prefix and suffix

```blade
<tk:field.group
    prefix="https://"
    suffix=".com"
>
    <tk:input
        name="site"
        :label="false"
        aria-label="Site"
    />
</tk:field.group>
```

Gray blocks with "https://" before the input and ".com" after it, attached to it. Inputs take `prefix` and `suffix` themselves (`<tk:input prefix="R$" />`); the group is for controls that do not, or for several controls between the same blocks.

### Prefix and suffix components

```blade
<tk:field.group label="Price">
    <tk:field.group.prefix icon="mdi:currency-usd" />
    <tk:input
        name="amount"
        :label="false"
        aria-label="Amount"
    />
    <tk:field.group.suffix label="USD" />
</tk:field.group>
```

`tk:field.group.prefix` and `tk:field.group.suffix` written inside the group take the element props, such as an `icon` or a `label`, or any content in their slot.

### Sizes

```blade
@foreach (['sm', 'md', 'lg'] as $size)
    <tk:field.group
        :$size
        label="Handle ({{ $size }})"
        prefix="@"
    >
        <tk:input
            :$size
            name="handle_{{ $size }}"
            :label="false"
            aria-label="Handle"
        />
    </tk:field.group>
@endforeach
```

`size` on the group sets the size of its label, texts, prefix and suffix; give the controls the same `size`.

### Validation in a group

```blade
<form wire:submit="applyCoupon">
    <tk:field.group
        label="Coupon"
        help="Try WELCOME10."
    >
        <tk:input
            wire:model="coupon"
            :label="false"
            aria-label="Coupon"
        />
        <tk:button
            type="submit"
            label="Apply"
        />
    </tk:field.group>
</form>
```

```php live
public string $coupon = '';

public function applyCoupon(): void
{
    $this->validate(
        ['coupon' => 'required|in:WELCOME10'],
        ['coupon.in' => 'This coupon is not valid.'],
    );
}
```

Applying an empty or unknown coupon shows the error under the whole row, not between the input and the button, so the row stays aligned. The input's border turns red and its `aria-describedby` still points to the error.

### Rows from data

```blade
@foreach ($links as $id => $link)
    <div wire:key="link-{{ $id }}">
        <tk:field.group prefix="https://">
            <tk:input
                wire:model="links.{{ $id }}.url"
                :label="false"
                aria-label="{{ $link['label'] }} URL"
            />
            <tk:button
                icon="mdi:delete-outline"
                aria-label="Remove {{ $link['label'] }}"
                wire:click="removeLink({{ $id }})"
            />
        </tk:field.group>
    </div>
@endforeach
```

```php live
public array $links = [
    1 => ['label' => 'Docs', 'url' => 'docs.acme.com'],
    2 => ['label' => 'Blog', 'url' => 'blog.acme.com'],
    3 => ['label' => 'Status', 'url' => 'status.acme.com'],
];

public function removeLink(int $id): void
{
    unset($this->links[$id]);
}
```

One row per link, each with its own remove button. In a Livewire `@foreach`, put the `wire:key` on an element that wraps each row, so removing a row keeps the others as they are.

### Inline layout

```blade
<tk:field
    inline
    align="right"
>
    <label
        for="news"
        data-tallkit-label
    >
        Newsletter
    </label>
    <input
        id="news"
        type="checkbox"
        data-tallkit-control
    />
</tk:field>
```

The label on the left and the checkbox at the end of the line, as `tk:checkbox` and `tk:switch` lay themselves out. `tk:field` places its children by their `data-tallkit-label`, `data-tallkit-control` and `data-tallkit-text` attributes.

### Inline alignment

```blade
@foreach (['left', 'justify-left', 'justify-right'] as $align)
    <tk:field.wrapper
        id="notify_{{ $align }}"
        label="Email notifications ({{ $align }})"
        help="Weekly summary of your orders."
        inline
        :$align
    >
        <input
            id="notify_{{ $align }}"
            type="checkbox"
            data-tallkit-control
            class="size-4"
        />
    </tk:field.wrapper>
@endforeach
```

With `inline`, `align` chooses where the control goes: `left` before the label, `right` right after it, `justify-left` and `justify-right` at the ends of the line.

## Props

### `tk:field.wrapper`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | `null` | The field whose validation error is shown. |
| `id` | string | `null` | The id of the control: the label's `for`, and the base of the ids of the description, help and error. Not derived from `name` here. |
| `inline` | bool | `false` | Puts the control and the label side by side, for checkboxes and switches. |
| `align` | string | `left` | With `inline`: `left` puts the control before the label, `right` after it. `justify-right` puts the label at the start and the control at the end of the line; `justify-left` puts the control at the start and the label at the end. |

Also accepts the [field props](../guides/shared-props.md#field-props): `label`, `description`, `help`, `prefix`, `suffix`, `badge`, `info`, `size`, `showError`... `bag` has no effect here: the error bag is the one of the control with the same `id`, or the one set with `error:bag`. When there is nothing around the control (no label, description, help, prefix or suffix), only the control and its error are rendered. Placed directly inside a `tk:field.group`, also through an `@include` or in the view of a component placed there (not in the slot of another component in the group, such as a `tk:dropdown`), that error is rendered below the group's row instead (before the group's help text), with the same `<id>-error` id.

### `tk:field.control`

Takes the [field control props](../guides/shared-props.md#field-control-props): `prepend`, `icon`, `iconTrailing`, `kbd`, `append` and `loading`, plus `size`. With none of them and no `class`, it renders the slot alone. It draws no border or background of its own: the form tags style it as their box, and with a control of your own the box is up to its `class` (`border rounded-lg h-10 items-center`...).

### `tk:field.group`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The label of the group, which names it. |
| `description` | string \| slot | `null` | Text under the label, which describes the group. |
| `help` | string \| slot | `null` | Text under the group. |
| `prefix` | string \| slot | `null` | A block attached before the controls. |
| `suffix` | string \| slot | `null` | A block attached after the controls. |
| `size` | string | `md` | Sets the size of the label, texts, prefix and suffix. |

`labelPrepend`, `labelAppend`, `badge` and `info` work as on the field props.

### `tk:field.group.prefix` and `tk:field.group.suffix`

Take `size` and the [element props](../guides/shared-props.md#element-props), so a block can have an icon, a label or any slot content.

### `tk:field`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `inline` | bool | `false` | Side-by-side layout. |
| `align` | string | `left` | With `inline`, as on `tk:field.wrapper`. |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:field.wrapper` | default | The control. |
| `tk:field.control` | default | The control. |
| `tk:field.group` | default | The controls to join. |
| `tk:field.group.prefix`, `tk:field.group.suffix` | default | The block content, in place of `label`. |
| `tk:field` | default | The label, control and texts, laid out by their data attributes. |

## Customization

Classes and attributes on `tk:field.wrapper` go to the parts through the prefixes of the [field props](../guides/shared-props.md#field-props) (`field:`, `label:`, `description:`, `help:`, `error:`, `group:`, `prefix:`, `suffix:`...); `tk:field.control` takes those of the [field control props](../guides/shared-props.md#field-control-props). On `tk:field.group`, `class` goes to the block that joins the controls, and `prefix:` / `suffix:` reach the blocks.

```blade
<tk:field.group
    prefix="@"
    prefix:class="font-mono"
    class="max-w-xs"
>
    <tk:input
        name="handle"
        :label="false"
        aria-label="Handle"
    />
</tk:field.group>
```

## Accessibility

The label is a `<label>` whose `for` is the field's id. The description, the help text and the error get the ids `<id>-description`, `<id>-help` and `<id>-error`, which the form controls list in their `aria-describedby` (the error only while it has a message, so a forced `invalid` with none adds no reference); a control of your own should do the same. The error is a polite live region. A `tk:field.group` with a label, a description or a help text is a `role="group"` labelled and described by them.

## Behavior notes

- The label is dimmed while the control inside has `disabled`.
- With `inline`, the field gets `data-tallkit-field-inline` with the `align` value, and the package CSS places the label, control and texts from it, in the `components` layer: a utility class on one of them (`<tk:checkbox align="right" label:class="col-start-2" />`) overrides that placement.
- A `tk:field.group` with `label:for` keeps a real `<label>` pointing to that id instead of becoming a named group.
- The validation error is read from the bag by `name`; without a `name`, no error is shown.
- Directly inside a `tk:field.group`, the validation error of a control with no label, description, help, prefix or suffix of its own is shown under the whole row, not between the controls, so the row stays aligned; its id is still `<id>-error`, as listed in the control's `aria-describedby`.
- In a `tk:field.group`, a control with icons, a clear button or a spinner (wrapped by `tk:field.control`) fills the free width of the row, and an invalid control keeps its red border on every side, including the sides next to the prefix and suffix.
- A nested Livewire component is a boundary: fields, steps or items it renders don't defer to, count in or inherit from a group, stepper or accordion of the parent's view.

## Related

- [Fieldset](fieldset.md): groups several fields under a `<legend>`, for a section of a form.
- [Label](label.md): the label alone, with the badge and info icon.
- [Error](error.md): a validation message placed by hand.
- [Input](input.md): the text input built on these tags.
