# Money

A currency input: the amount is typed and shown in the currency's format (`1.234,50` in reais, `1,234.50` in dollars), with the symbol attached, while the Livewire property and the submitted form receive a plain number. It is a [`tk:input`](input.md) with a money mask.

## Usage

```blade
<tk:money
    wire:model="price"
    label="Price"
/>
```

```php live
public float $price = 1234.5;
```

With the app in Brazilian Portuguese, a field with "R$" at the start showing `1.234,50`. As the user types, thousands separators and the decimal comma are placed for them; `$price` receives the number with a dot as the decimal separator, e.g. `'987.65'`.

### A specific currency

```blade
<tk:money
    name="amount"
    currency="USD"
/>
<tk:money
    name="total"
    currency="EUR"
    position="append"
/>
```

`$` before a `1,234.50` format; `€` after a `1.234,50` format. Without `currency`, the currency follows the app's locale: BRL for Portuguese (EUR for `pt_PT` or `pt-PT`), USD for English (GBP for `en_GB`), JPY for Japanese, EUR otherwise.

### Amounts in cents

```blade
<tk:money
    wire:model="cents"
    currency="USD"
    as="cents"
/>
```

```php live
public int $cents = 1999;
```

The field shows `19.99`, and `$cents` receives whole cents: typing `25.50` sets it to `2550`.

### Other currencies

```blade
<tk:money
    name="budget"
    label="Budget (GBP)"
    currency="GBP"
/>
<tk:money
    name="yen_price"
    label="Price (JPY)"
    currency="JPY"
/>
```

`GBP` takes the `£` symbol and a `1,234.50` format; `JPY` takes `¥` and has no decimals.

### Custom format

```blade
<tk:money
    name="fuel_price"
    label="Fuel price per liter"
    currency="USD"
    precision="3"
/>
<tk:money
    name="fee"
    label="Fee (CHF)"
    symbol="CHF"
    delimiter="."
    thousands="'"
/>
<tk:money
    name="donation"
    label="Donation"
    currency="EUR"
    prepend="Total"
    append="EUR"
/>
```

`symbol`, `delimiter`, `thousands` and `precision` override what the currency sets, or set the format of a currency the component does not know; `prepend` and `append` replace the content around the amount.

### With input props

```blade
<tk:money
    wire:model="shipping"
    label="Shipping"
    currency="USD"
    help="Leave empty for free shipping."
    clearable
/>
<tk:money
    wire:model="discount"
    label="Discount"
    currency="USD"
    size="lg"
/>
```

```php live
public ?string $shipping = null;

public ?string $discount = '15.5';
```

It is a `tk:input`, so `help`, `size` and `clearable` work as usual.

## Props

### `tk:money`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `currency` | string | from the locale | `BRL`, `USD`, `EUR`, `GBP` or `JPY`. Sets all the format props below; any of them given on the tag takes precedence. Another code sets nothing: give `symbol`, `delimiter` and `thousands` yourself. |
| `symbol` | string | from the currency | The currency symbol shown beside the amount. |
| `delimiter` | string | from the currency | The decimal separator. |
| `thousands` | string | from the currency | The thousands separator. |
| `precision` | int | `2` (`0` for JPY) | The number of decimal places. |
| `position` | string | `prepend` | Where the symbol goes: `prepend` (before) or `append` (after). |
| `placeholder` | string | from the currency | The placeholder, such as `0,00`. |
| `as` | string | `decimal` | The value sent to Livewire and the form: `decimal` (`'1234.50'`) or `cents` (`123450`). |
| `prepend`, `append` | string \| slot | the symbol | Replace the content before or after the amount. |

Also accepts the props of [`tk:input`](input.md) (`label`, `help`, `size`, `clearable`...) and the [field props](../guides/shared-props.md#field-props). `wire:model` binds the number; its modifiers work as on any input in Livewire 4: `.blur` and `.change` only choose when the value syncs, `.live` (with `.debounce.500ms`, `.blur`...) and `.lazy` send it to the server.

## Customization

As [`tk:input`](input.md#customization): classes go to the box, other attributes to the `<input>`, and the parts take the input's prefixes.

```blade
<tk:money
    wire:model="price"
    class="max-w-40"
    input:class="text-end tabular-nums"
/>
```

## Accessibility

A text input with `inputmode="decimal"` (`numeric` with no decimals), so phones show a number keyboard. The symbol is visible text next to the input; include the currency in the `label` when it is not obvious from the page.

## Behavior notes

- The displayed text is formatted, but a native form submit sends the plain number under the field's `name`, as Livewire does.
- A value set on the server, or changed by a Livewire update, is shown formatted in the field.
- A value with more decimals than `precision` is rounded half up for display.
- Leaving the field pads the decimals to `precision` (`1.234,5` becomes `1.234,50`); the amount sent stays the same.
- In `cents` mode, amounts too large for a JavaScript number are sent as strings of digits, without losing precision.
- In a right-to-left page the currency symbol keeps its own order (R$, not $R).

## Related

- To show an amount as text, outside a field, use `TALLKit::formatMoney($amount, 'BRL')` in PHP or `$tallkit.formatMoney(amount, 'BRL')` in Alpine: same symbol, separators and decimals as the field ([PHP](../guides/php.md), [JavaScript](../guides/javascript.md#the-tallkit-object)).
- [Input](input.md): the input it is built on, with masks for other formats.
- [Slider](slider.md): picking a number in a range.
