# Heading

A title in the type scale of the other components: bolder and two steps larger than body text of the same size. With `level` it is a real `<h1>`–`<h6>`; without it, a `<p>` that only looks like a heading. It takes the element props, so it can carry an icon, a badge or a suffix.

## Usage

```blade
<tk:heading
    level="2"
    label="Billing"
/>
```

An `<h2>` with "Billing" in large, extra-bold text, in the strong neutral color (white in dark mode). The label is translated.

### Without a level

```blade
<tk:heading label="Looks like a heading, reads as a paragraph" />
```

Without `level` the heading is a `<p>` that only looks like a heading, for a title that should not enter the document outline.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'] as $size)
    <tk:heading
        level="3"
        :$size
        :label="'Heading ' . $size"
    />
@endforeach
```

`size` moves the heading along the same scale as the other components, from `xs` to `3xl`.

### Scale

```blade
@foreach (['smallest', 'small', 'default', 'large', 'largest'] as $scale)
    <tk:heading
        level="3"
        :$scale
        :label="ucfirst($scale)"
    />
@endforeach
```

`scale` sets how far above body text of the same size the heading is, from `smallest` to `largest` (the default).

### Sizes and colors

```blade
<tk:heading
    level="1"
    size="2xl"
    label="Dashboard"
/>
<tk:heading
    level="3"
    size="sm"
    variant="subtle"
    label="Last 30 days"
/>
<tk:heading
    level="3"
    color="blue"
    icon="mdi:information"
    label="Tips"
/>
```

`size` moves the heading along the same scale as the other components; `variant` and `color` change its color. The last one has an info icon before the text, both in blue.

### Strong and accent

```blade
<tk:heading
    level="3"
    label="Default"
/>
<tk:heading
    level="3"
    variant="strong"
    label="Strong"
/>
<tk:heading
    level="3"
    variant="accent"
    label="Accent"
/>
```

`variant` also takes `strong`, a darker neutral than the default, and `accent`, the theme's accent color.

### Icons, badges and info

```blade
<tk:heading
    level="3"
    icon="mdi:home"
    label="Home"
/>
<tk:heading
    level="3"
    badge="Beta"
    label="Reports"
/>
<tk:heading
    level="3"
    suffix="12 items"
    label="Orders"
/>
<tk:heading
    level="3"
    info="Totals are updated every hour."
    label="Revenue"
/>
```

The element props work on a heading: `icon` before the text, `badge` and `suffix` after it, and `info` for a help icon whose tooltip holds the text. The suffix flows with the text: when the heading wraps, it follows the last word (or goes right under the text) and never breaks in two lines. Both sit in a block span, which `content:class` styles.

### A heading with more than text

```blade
<tk:heading
    level="2"
    badge="3"
>
    Open invoices
</tk:heading>
```

The slot takes the place of `label`, and the badge sits after it, vertically centered on the line.

### Badge from state

```blade
@php($open = collect($invoices)->where('status', 'open')->count())

<tk:heading
    level="2"
    :badge="$open ?: null"
>
    Open invoices
</tk:heading>

<tk:button
    size="sm"
    icon="mdi:cash"
    wire:click="payInvoice"
    :disabled="! $open"
>
    Pay one
</tk:button>
```

```php live
public array $invoices = [
    ['number' => 'INV-1001', 'status' => 'open'],
    ['number' => 'INV-1002', 'status' => 'open'],
    ['number' => 'INV-1003', 'status' => 'paid'],
];

public function payInvoice(): void
{
    foreach ($this->invoices as $index => $invoice) {
        if ($invoice['status'] === 'open') {
            $this->invoices[$index]['status'] = 'paid';

            return;
        }
    }
}
```

The badge counts the open invoices and follows the state: each "Pay one" pays the next open invoice and lowers it. With none left, `null` removes the badge and the button is disabled.

### Title and text together

```blade
<tk:heading
    level="2"
    label="Notifications"
/>
<tk:text label="Choose what we email you about." />
```

A heading followed by a `tk:text` gets a small gap under it, without margins of your own.

### A heading you can link to

```blade
<tk:heading
    level="2"
    label="Billing details"
    anchor
/>
<tk:heading
    level="2"
    anchor="faq"
>
    Frequently asked questions
</tk:heading>
```

The first heading gets `id="billing-details"`, the second `id="faq"`. Hovering a heading, or reaching its link with Tab, shows a `#` after the text that links to `#billing-details`; copying it gives a URL that scrolls straight to the section, which stops 6rem below the top of the window so a sticky header does not cover it.

## Props

### `tk:heading`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `level` | int | `null` | The heading level, `1` to `6`, rendered as `<h1>`–`<h6>`. Without it (or with another value) the tag is a `<p>`. |
| `label` | string \| slot | `null` | The text, translated. The default slot takes its place when it has content. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. |
| `scale` | string | `largest` | How far above body text of the same `size` it is: `smallest`, `small`, `default`, `large` or `largest`. |
| `variant` | string | dark neutral | The neutral color: by default a dark gray, `strong` a darker one, `subtle` muted, `accent` the accent color, or `none` for no color class. |
| `color` | string | `null` | A palette: a color name (`blue`, `red`...), `accent` (as `variant="accent"`) or `inverse`. Takes precedence over `variant`. |
| `anchor` | bool \| string | `false` | Gives the heading an `id` and a `#` link to it. `true` makes the id from the text (`Str::slug` of the translated label or of the slot's text); a string is the id. An `id` written on the tag wins over both. |

Also accepts the [element props](../guides/shared-props.md#element-props) (`icon`, `badge`, `suffix`, `kbd`...) and `info` (a help icon at the end with this text as its tooltip). `as` on the tag sets any other element (`as="legend"`).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:heading` | default | The text, in place of `label`. |

## Customization

Classes and attributes on the tag go to the heading element; the parts from the element props take their prefixes (`icon:`, `badge:`...).

```blade
<tk:heading
    level="2"
    label="Billing"
    class="tracking-tight"
    icon="mdi:credit-card"
    icon:class="text-zinc-400"
/>
```

With `anchor`, the link takes the `anchor:` prefix, and a `scroll-mt-*` class on the tag replaces the default scroll margin (`scroll-mt-24`), for a taller or shorter sticky header.

```blade
<tk:heading
    level="2"
    label="Billing"
    anchor
    class="scroll-mt-32"
    anchor:class="text-blue-500"
/>
```

## Accessibility

Only `level` makes it a heading for assistive technology: without it, the text is read as a paragraph, however large it looks. Choose the level by the document outline, and the look with `size` and `scale`.

The `anchor` link is a real link, reached with Tab and shown while it has keyboard focus. Its accessible name is "Link to this section: " followed by the heading's text (translated), so it is not announced as a bare "#". The heading itself is named by its text alone (`aria-labelledby` on the text, `{id}-text`), so the link's name isn't read as part of the title in a list of headings; an `aria-label` or `aria-labelledby` of your own on the tag replaces it.

## Behavior notes

- With no label, no slot content and no other part (icon, badge...), nothing is rendered.
- The heading is as wide as its text (`w-fit`), so a background or border on it hugs the text.
- It is aligned to the start: its parts (icon, badge...) and the lines of a title that wraps line up with the start of the heading, also inside a button or a flex row whose text is centered. To center a heading, put `text-center` (and `justify-center`, when it has an icon or a set width) on it, as `tk:empty` and `tk:status` do.
- `anchor` needs some text: a heading without label or slot content gets no id and no link. Only `anchor` headings get the scroll margin.
- The scroll margin adds to a `scroll-padding-top` the page may set on `<html>` for its own sticky header; in that case drop it with `class="scroll-mt-0"`.
- The link goes after the heading's other parts (badge, `append`...). It is invisible until hovered or focused, but still takes its space, so the heading does not move when it shows.
- Ids made from the text must be unique on the page: two headings with the same text get the same id; give one of them `anchor="..."`.

## Related

- [Text](text.md): body text in the same scale, for the paragraph under a heading.
- [Legend](legend.md): the heading of a `<fieldset>`.
- [Element](element.md): the building block it is made of.
