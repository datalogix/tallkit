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

### Long text cut to a few lines

```blade
<tk:text
    clamp="3"
    :label="$description"
/>
```

```php live
public string $description = 'The new landing page needs a hero with the product photo, three columns with the benefits and a form for the newsletter.'.PHP_EOL.'The client sent the texts by e-mail.'.PHP_EOL.'The photos are in the shared folder, but the logo must be the new one, in the version for dark backgrounds.'.PHP_EOL.'Deliver by Friday.';
```

The description shows its first three lines and a "Show all" button under them; the button opens the rest and becomes "Show less". A text that fits in three lines has no button. The line breaks are kept, as `label` turns each into a `<br>`.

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
| `variant` | string | default | `strong` (darker), `subtle` (muted), `accent` (the accent color, as `color="accent"`, kept as its alias), `none` (no color class), or the default body color. |
| `color` | string | `null` | A palette: a color name (`red`, `green`...), `accent` or `inverse` (the strongest text: dark in light mode, light in dark mode). Takes precedence over `variant`. |
| `clamp` | int | `null` | Cuts the text at this many lines, from 1 to 10, with a button under it that shows the rest. The button appears only when the text is longer. |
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

With `clamp`, `more:` reaches the button (a ghost [`tk:button`](button.md)), and `more:label` and `less:label` replace its two texts ("Show all" and "Show less"):

```blade
<tk:text
    clamp="2"
    more:label="Read the whole description"
    less:label="Read less"
    more:class="text-accent"
>
    A text long enough to go past two lines on a phone, so the button shows and its own texts can be seen in place of the default ones.
</tk:text>
```

## Accessibility

Plain text in a `<p>`; read in order. With `clamp`, the whole text is still in the page, so screen readers read all of it; the button has `aria-expanded` and `aria-controls` pointing to the text, and is reached with Tab and pressed with Enter or Space. A link or button in the hidden lines is still reached with Tab, and the text opens when it takes the focus, so the focused element is never hidden. A paragraph that names something (a field, a section) should be linked to it with `aria-describedby`, as the field props do for their description and help.

## Behavior notes

- With no label, no slot content and no other part (icon, badge...), nothing is rendered.
- A `tk:text` right after a `tk:heading` gets a small gap above it.
- With `clamp`, the button is shown or hidden again when the width or the text changes and once the web fonts have loaded, and an open text stays open across Livewire updates. Classes changed by a Livewire update do not reach a clamped text, which keeps the ones it was rendered with.
- To keep the line breaks of a clamped text, pass it as `label`, which turns them into `<br>`; a `whitespace-pre-line` class would also show the line breaks around the text in the component's markup.

## Related

- [Heading](heading.md): the title above the text.
- [Link](link.md): text that links somewhere, built on this tag.
- [Element](element.md): the building block it is made of.
