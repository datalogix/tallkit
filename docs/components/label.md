# Label

The label of a form field: the text above the control, with optional icon, badge, help icon and content on either side, such as a "Forgot password?" link. Every form control renders it from its `label` prop; use the tag directly for a control of your own.

## Usage

```blade
<tk:label
    for="nickname"
    label="Nickname"
/>
<input
    id="nickname"
    name="nickname"
/>
```

A `<label for="nickname">` with "Nickname" in semibold, in the strong text color. Clicking it focuses the input, as a native label does. The label gets the id `nickname-label`, for an `aria-labelledby` elsewhere.

### Content beside the label

```blade
<tk:input
    name="password"
    type="password"
>
    <x-slot:label-append>
        <tk:link
            href="/forgot-password"
            label="Forgot password?"
        />
    </x-slot:label-append>
</tk:input>
```

"Password" at the start of the line and the link at the end. `labelPrepend` places content before the label in the same way.

### Badge and help icon

```blade
<tk:input
    name="company"
    badge="Optional"
    info="Shown on your invoices."
/>
```

The label is followed by an "Optional" badge and a help icon whose tooltip shows the text. Both are props of the field, passed on to its label.

### Visible only to screen readers

```blade
<tk:input
    name="search"
    label="Search"
    label:sr-only
    icon="mdi:magnify"
/>
```

The label is not shown, but screen readers still announce the input as "Search".

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl'] as $size)
    <tk:label
        :$size
        label="Shipping method ({{ $size }})"
    />
@endforeach
```

`size` sets the text size, from `xs` to `3xl`.

### Icon

```blade
<tk:label
    label="Delivery address"
    icon="mdi:map-marker-outline"
/>
```

A map pin before "Delivery address". The other element props (`badge`, `suffix`...) work on the label in the same way.

### Before and after the label

```blade
<tk:label label="Tags">
    <x-slot:labelPrepend>
        <tk:icon name="mdi:tag-outline" />
    </x-slot:labelPrepend>
    <x-slot:labelAppend>
        <span class="text-xs text-zinc-500 dark:text-zinc-400">3 of 5</span>
    </x-slot:labelAppend>
</tk:label>
```

A tag icon before "Tags" and a "3 of 5" counter at the end of the line: `tk:label` takes the `labelPrepend` and `labelAppend` slots itself.

### Label attributes from a field

```blade
<tk:input
    name="coupon_code"
    label="Coupon code"
    label:class="uppercase tracking-wide text-xs"
/>
```

"COUPON CODE" in small, spaced capitals: a form control passes its `label:` attributes to its label.

## Props

### `tk:label`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The text, translated. The default slot takes its place. |
| `for` | string | `null` | The id of the control. Makes the label a `<label for>` and gives it the id `<for>-label`. |
| `as` | string | `label` with `for`, `span` without | The element to render. |
| `labelPrepend` | slot | `null` | Content at the start of the line, before the label. |
| `labelAppend` | slot | `null` | Content at the end of the line, after the label. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. |
| `srOnly` | bool | `false` | Hides the label visually, keeping it for screen readers. |
| `info` | string \| slot | `null` | A help icon after the label, with this text as its tooltip. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`icon`, `badge`, `suffix`...).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:label` | default | The text, in place of `label`. |
| `tk:label` | `labelPrepend` | Content before the label. |
| `tk:label` | `labelAppend` | Content after the label. |

## Customization

Classes and attributes go to the inner element that holds the text. To reach the other parts, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `container:` | `tk:label` | The `<label>` (or `<span>`) element. |
| `area:` | `tk:label` | The row holding the label and the prepend or append content, when there is any. |
| `label-prepend:` | `tk:label` | The prepend content. |
| `label-append:` | `tk:label` | The append content. |
| `info:` | `tk:label` | The help icon. |

From a field, the label takes the `label:` prefix: `<tk:input name="email" label:class="text-lg" />`.

## Accessibility

With `for`, a native `<label>` linked to the control. Without it (a `<span>`), clicking the label still focuses the control of the same field, checks a checkbox, or picks a radio; but it does not name the control, so give the control an `aria-labelledby` pointing to the label.

## Behavior notes

- With no label and no slot content, nothing is rendered, including the prepend and append content.

## Related

- [Field](field.md): the layout of label, control, help and error that renders it.
- [Input](input.md): the `label`, `badge`, `info`, `labelPrepend` and `labelAppend` props pass through to this tag.
- [Legend](legend.md): the title of a fieldset.
