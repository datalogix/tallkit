# Text

A paragraph of body text in the type scale and colors of the other components, for descriptions, hints and captions. It takes the element props, so it can carry an icon or a badge, and renders nothing when it has no content.

## Usage

```blade
<tk:text label="Invoices are issued on the first day of each month." />
```

A `<p>` in the base size and the default text color (lighter in dark mode). The label is translated, and line breaks in it are kept.

### Sizes, weights and colors

```blade
<tk:text
    size="sm"
    variant="subtle"
    label="Last updated 5 minutes ago"
/>
<tk:text
    weight
    label="Total: R$ 120,00"
    variant="strong"
/>
<tk:text
    color="red"
    icon="mdi:alert-circle"
    label="Payment failed."
/>
```

Small muted text; bold, darker text; red text with an icon before it.

### Inside other markup

```blade
<tk:text
    as="span"
    size="xs"
>
    {{ $user->email }}
</tk:text>
```

```php live
public function with(): array
{
    return ['user' => (object) ['email' => 'ana.souza@example.com']];
}
```

`as` renders another element, here a `<span>` inside a line; the slot takes the place of `label` and is not translated.

### Sizes

```blade
@foreach (['xs', 'sm', 'md', 'lg', 'xl', '2xl', '3xl'] as $size)
    <tk:text
        :$size
        :label="'The quick brown fox · ' . $size"
    />
@endforeach
```

`size` sets the font and icon size, from `xs` to `3xl`.

### Scale

```blade
@foreach (['smallest', 'small', 'large', 'largest'] as $scale)
    <tk:text
        :$scale
        :label="ucfirst($scale)"
    />
@endforeach
```

`scale` moves the font size one or two steps from `size`: down with `smallest` and `small`, up with `large` and `largest`.

### Accent and other colors

```blade
<tk:text
    variant="accent"
    label="Accent text"
/>
<tk:text
    color="green"
    icon="mdi:check-circle"
    label="Payment received."
/>
```

The `accent` variant follows the theme's accent color; `color` takes any palette color and wins over `variant`.

### Icons, badges and info

```blade
<tk:text
    icon="mdi:map-marker"
    label="São Paulo, Brazil"
/>
<tk:text
    badge="New"
    label="Weekly report"
/>
<tk:text
    label="Storage used"
    suffix="4.2 GB of 10 GB"
/>
<tk:text
    label="Billing email"
    info="Invoices and receipts go to this address."
/>
```

A pin before the city, a "New" badge after the title, a suffix after the label, and a help icon whose tooltip shows the `info` text.

### Bound text

```blade
<tk:textarea
    wire:model.live="bio"
    label="Bio"
    rows="3"
/>
<tk:text
    variant="subtle"
    :label="$bio"
/>
```

```php live
public string $bio = 'Product designer in São Paulo.'.PHP_EOL.'Loves typography.';
```

The text follows the Livewire property as the user types in the textarea, and keeps the line breaks of the label.

### Rendering from data

```blade
@foreach ($payments as $payment)
    <tk:text
        :color="['paid' => 'green', 'failed' => 'red', 'pending' => 'amber'][$payment['status']]"
        :icon="['paid' => 'mdi:check-circle', 'failed' => 'mdi:close-circle', 'pending' => 'mdi:clock-outline'][$payment['status']]"
        wire:key="payment-{{ $payment['id'] }}"
    >
        {{ $payment['customer'] }} ·
        <tk:text
            as="span"
            size="sm"
            weight
        >
            {{ $payment['amount'] }}
        </tk:text>
    </tk:text>
@endforeach
```

```php live
public array $payments = [
    ['id' => 1, 'customer' => 'Ana Souza', 'amount' => '$ 120.00', 'status' => 'paid'],
    ['id' => 2, 'customer' => 'Bruno Lima', 'amount' => '$ 89.90', 'status' => 'failed'],
    ['id' => 3, 'customer' => 'Carla Mendes', 'amount' => '$ 45.00', 'status' => 'pending'],
];
```

One line per payment, with a color and an icon picked from its status; the amount is a bold `<span>` inside the line.

## Props

### `tk:text`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The text, translated. The default slot takes its place. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. Sets the font and icon size. |
| `scale` | string | `null` | `smallest`, `small`, `large` or `largest`: moves the font size one or two steps from `size`. |
| `weight` | bool | `false` | Uses the heavier weight of the size. |
| `variant` | string | default | `strong` (darker), `subtle` (muted), `accent` (the accent color), `none` (no color class), or the default body color. |
| `color` | string | `null` | A color name (`red`, `green`...). Takes precedence over `variant`. |
| `info` | string | `null` | A help icon at the end, with this text as its tooltip (`info:` reaches the icon). |

Also accepts the [element props](../guides/shared-props.md#element-props) (`icon`, `badge`, `suffix`...) and `as` for the element to render (`p` by default; `href` makes it a link).

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:text` | default | The text, in place of `label`. |

## Customization

Classes and attributes go to the element; the parts take the prefixes of the element props (`icon:`, `badge:`...).

```blade
<tk:text
    label="Draft"
    icon="mdi:pencil"
    class="italic"
    icon:class="text-amber-500"
/>
```

## Accessibility

Plain text in a `<p>`; read in order. A paragraph that names something (a field, a section) should be linked to it with `aria-describedby`, as the field props do for their description and help.

## Behavior notes

- With no label, no slot content and no other part (icon, badge...), nothing is rendered.
- A `tk:text` right after a `tk:heading` gets a small gap above it.

## Related

- [Heading](heading.md): the title above the text.
- [Link](link.md): text that links somewhere, built on this tag.
- [Element](element.md): the building block it is made of.
