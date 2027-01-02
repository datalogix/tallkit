# Legend

The title of a `<fieldset>`, styled as a heading. [`tk:fieldset`](fieldset.md) renders it from its `label`; write the tag yourself inside a fieldset of your own, or when the title needs markup the `label` prop cannot carry.

## Usage

```blade
<fieldset>
    <tk:legend label="Shipping address" />

    <tk:input name="street" />
    <tk:input name="city" />
</fieldset>
```

A `<legend>` with "Shipping address" in the heading style (extra-bold, two steps above body text), which names the fieldset for screen readers.

### With an icon and a badge

```blade
<tk:fieldset>
    <tk:legend
        label="Billing"
        icon="mdi:credit-card"
        badge="Optional"
    />

    <tk:input name="tax_id" />
</tk:fieldset>
```

The icon before the title and the badge after it, vertically centered on the line.

### Sizes

```blade
@foreach (['sm', 'md', 'lg', 'xl'] as $size)
    <fieldset>
        <tk:legend
            :$size
            label="Payment method ({{ $size }})"
        />
    </fieldset>
@endforeach

<fieldset>
    <tk:legend
        size="md"
        scale="smallest"
        label="Payment method (scale smallest)"
    />
</fieldset>
```

`size` comes from `tk:heading`, from `xs` to `3xl`; `scale` sets how far above body text the title is.

### Variants and colors

```blade
@foreach (['strong', 'subtle', 'accent'] as $variant)
    <fieldset>
        <tk:legend
            :$variant
            label="Notifications ({{ $variant }})"
        />
    </fieldset>
@endforeach

<fieldset>
    <tk:legend
        color="red"
        icon="mdi:alert-outline"
        label="Danger zone"
    />
</fieldset>
```

`variant` picks a neutral color (`strong`, `subtle`, `accent`) and `color` any palette color, here red for a section of destructive settings.

### Dimmed when disabled

```blade
<tk:fieldset disabled>
    <tk:legend
        label="Team plan"
        badge="Upgrade to edit"
    />

    <tk:input
        name="seats"
        label="Seats"
        type="number"
    />
</tk:fieldset>
```

Inside a disabled `tk:fieldset` the legend is dimmed together with the fields, which cannot be edited.

## Props

### `tk:legend`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The title, translated. The default slot takes its place. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`icon`, `badge`, `suffix`...) and the props of [`tk:heading`](heading.md) (`size`, `scale`, `variant`, `color`).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:legend` | default | The title, in place of `label`. |

## Customization

Classes and attributes go to the `<legend>` element; the parts take the prefixes of the element props (`icon:`, `badge:`...).

```blade
<fieldset>
    <tk:legend
        label="Billing"
        size="sm"
        variant="subtle"
        class="uppercase tracking-wide"
    />
</fieldset>
```

## Accessibility

A native `<legend>`: as the first child of a `<fieldset>`, it names the group, and screen readers announce it when focus enters any field inside.

## Behavior notes

- With no label, no slot content and no other part (icon, badge...), nothing is rendered.
- It is dimmed while its `tk:fieldset` is disabled.

## Related

- [Fieldset](fieldset.md): the group that renders a legend from its `label`.
- [Heading](heading.md): the same style for titles that are not fieldset legends.
- [Label](label.md): the label of a single field.
