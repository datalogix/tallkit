# Credit card

A picture of a payment card that follows the card fields as the user types (number, cardholder name, expiration and security code), with the brand detected from the number, plus the fields themselves, ready to drop in a checkout.

```
tk:credit-card              the card alone
tk:credit-card.form         the card with its fields
├── tk:credit-card
└── tk:credit-card.fields
tk:credit-card.fields       the fields alone
```

| You want | Use |
|----------|-----|
| Only the card | `tk:credit-card` |
| The card with its fields, laid out | `tk:credit-card.form` |
| Only the fields | `tk:credit-card.fields` |

The card never binds to anything: it finds the fields by their `autocomplete` token (`cc-number`, `cc-name`...) and reads them. The fields are ordinary `tk:input` and `tk:select`, so they bind, validate and show errors like any other.

## Usage

### Only the card

```blade
<form>
    <tk:credit-card />

    <tk:input
        name="number"
        label="Card number"
        autocomplete="cc-number"
    />
    <tk:input
        name="holder"
        label="Cardholder name"
        autocomplete="cc-name"
    />
    <tk:input
        name="expiration"
        label="Expiration"
        placeholder="MM/YY"
        autocomplete="cc-exp"
    />
    <tk:input
        name="cvv"
        label="Security code"
        autocomplete="cc-csc"
    />
</form>
```

The card follows the fields of the closest `<form>`. The inputs, their names and their layout are yours: the card reads any field with a card `autocomplete` token, whatever its name and whether it is a `tk:input` or not, and `tk:input` gives these tokens their masks. A split expiration works too: a field with `cc-exp-month` and one with `cc-exp-year` are combined, and a missing part shows as `MM` or `YYYY`. Without a `<form>` around, give the element that holds the fields an `id` and the card `for` with it (`<tk:credit-card for="payment-fields" />`).

Outside a form and with no `for`, the card shows only the values given in `options`, as for a saved card:

```blade
<tk:credit-card
    :options="[
        'number' => '•••• •••• •••• 4242',
        'holderName' => 'Jane Doe',
        'expirationDate' => '12/30',
        'type' => 'visa',
    ]"
/>
```

A number with anything other than digits and spaces is printed as given, so a masked number keeps its dots. `type` sets the brand when the number alone cannot tell it.

### The card with its fields

```blade
<form wire:submit="pay">
    <tk:credit-card.form
        name="payment"
        required
    />

    <tk:button
        type="submit"
        variant="primary"
        label="Pay"
    />
</form>
```

```php live
public array $payment = [
    'number' => '',
    'holder_name' => '',
    'expiration_month' => '',
    'expiration_year' => '',
    'cvv' => '',
];

public function pay(): void
{
    $this->validate([
        'payment.number' => ['required'],
        'payment.holder_name' => ['required'],
        'payment.expiration_month' => ['required'],
        'payment.expiration_year' => ['required'],
        'payment.cvv' => ['required'],
    ]);
}
```

The card, then "Card number" and "Cardholder name" on full rows, then "Month", "Year" and "Security code" side by side. Typing `3782 8224 6310 005` shows `3782 822463 10005` on the card with the American Express logo and colors; choosing `04` and `2030` shows `04/2030`. Focusing the security code turns the card to its back, and focusing any other field turns it to the front. The number takes up to 19 digits in groups of four, the security code up to 4 digits, the name up to 26 characters, and the year lists the current year and the next ten.

`name` nests the fields under one key (`payment[number]`, `payment[expiration_month]`...), and inside a Livewire component that has the property each one binds itself to the same path. After the user fills them in, `$payment` holds `['number' => '4111 1111 1111 1111', 'holder_name' => 'Jane Doe', 'expiration_month' => '04', 'expiration_year' => '2030', 'cvv' => '123']`. `required` marks all of them. Without `name`, the keys are the field names alone (`number`, `holder_name`...), and each field binds to the component property with that name (`$number`, `$holder_name`...) when there is one. With `expiration="input"` the month and year selects become one `MM/YY` input, with a mask, and the key is `expiration` (`'12/30'`).

### Expiration as one input

```blade
<tk:credit-card.form
    name="payment"
    expiration="input"
/>
```

`expiration="input"` replaces the month and year selects with one `MM/YY` input, masked as the user types and sent as `expiration`.

### Only the fields

```blade
<form wire:submit="pay">
    <tk:credit-card.fields
        name="payment"
        required
    />

    <tk:button
        type="submit"
        variant="primary"
        label="Pay"
    />
</form>
```

The same fields as `tk:credit-card.form`, with the same props, keys and binding, without the card. To show the card in a place of your own, add a `tk:credit-card` in the same `<form>`, here on the left of the fields:

```blade
<form
    wire:submit="pay"
    class="grid gap-8 md:grid-cols-2"
>
    <tk:credit-card />

    <tk:credit-card.fields
        name="payment"
        required
    />
</form>
```

```php live
public array $payment = [
    'number' => '',
    'holder_name' => '',
    'expiration_month' => '',
    'expiration_year' => '',
    'cvv' => '',
];

public function pay(): void
{
    $this->validate([
        'payment.number' => ['required'],
        'payment.holder_name' => ['required'],
        'payment.expiration_month' => ['required'],
        'payment.expiration_year' => ['required'],
        'payment.cvv' => ['required'],
    ]);
}
```

### Fields outside a form

```blade
<tk:credit-card for="payment-fields" />

<div
    id="payment-fields"
    class="grid gap-4"
>
    <tk:input
        name="payment_number"
        label="Card number"
        autocomplete="cc-number"
    />
    <tk:input
        name="payment_holder"
        label="Cardholder name"
        autocomplete="cc-name"
    />
    <div class="grid grid-cols-2 gap-4">
        <tk:select
            name="payment_month"
            label="Month"
            autocomplete="cc-exp-month"
            :options="['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12']"
        />
        <tk:select
            name="payment_year"
            label="Year"
            autocomplete="cc-exp-year"
            :options="['2027', '2028', '2029', '2030']"
        />
    </div>
</div>
```

`for` points the card to the element that holds the fields, by id or CSS selector. The month and year fields (`cc-exp-month`, `cc-exp-year`) are combined into one expiration on the card.

### Other brands and the back

```blade
<div class="grid gap-6 sm:grid-cols-2">
    @foreach ([
        ['number' => '•••• •••• •••• 4444', 'holderName' => 'John Smith', 'expirationDate' => '08/28', 'type' => 'mastercard'],
        ['number' => '•••• •••••• •0005', 'holderName' => 'Acme Inc.', 'expirationDate' => '03/29', 'type' => 'americanexpress'],
        ['number' => '•••• •••• •••• 1117', 'cvv' => '321', 'type' => 'discover', 'back' => true],
    ] as $card)
        <tk:credit-card :options="$card" />
    @endforeach
</div>
```

Saved cards of other brands, set with `type`. `back` in `options` starts the card on its back face, which shows the `cvv`.

### Custom face

```blade
<tk:credit-card
    :options="[
        'number' => '4111111111111111',
        'holderName' => 'Jane Doe',
        'expirationDate' => '12/30',
    ]"
>
    <x-slot:front-svg>
        <div class="flex aspect-[750/471] flex-col justify-end gap-2 rounded-3xl bg-gradient-to-br from-zinc-900 to-indigo-900 p-8 font-mono text-white">
            <span
                class="text-xl tracking-widest"
                x-text="displayNumber()"
            ></span>
            <span
                class="text-sm uppercase opacity-80"
                x-text="values.holderName"
            ></span>
        </div>
    </x-slot:front-svg>
</tk:credit-card>
```

The `front-svg` slot replaces the drawing of the front. Its content sits inside the card's Alpine scope, so it can print `values.holderName` and the formatted `displayNumber()`; the brand logo is still placed over the top corner.

## Props

### `tk:credit-card`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `for` | string | the closest `<form>` | The id of the element whose fields the card follows, or a CSS selector for it. |
| `options` | array | `null` | Initial values and settings, below. |

Keys of `options`:

| Key | Default | Description |
|-----|---------|-------------|
| `number` | `null` | The card number shown before a field provides one. |
| `holderName` | `null` | The cardholder name. |
| `expirationDate` | `null` | The expiration, shown as given (`12/30`). |
| `cvv` | `null` | The security code, shown on the back. |
| `type` | detected | Forces the brand: `americanexpress`, `diners`, `discover`, `elo`, `hipercard`, `jcb`, `maestro`, `mastercard`, `unionpay` or `visa`. Any other name shows no brand. |
| `back` | `false` | Starts with the back of the card showing. |
| `for` | `null` | As the `for` prop, which wins when both are given. |

### `tk:credit-card.form`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | `null` | Nests the fields under this key: `payment` gives `payment[number]`, `payment[holder_name]`, `payment[expiration_month]`, `payment[expiration_year]` and `payment[cvv]`. |
| `expiration` | string | `select` | `select` asks for the expiration in a month select (`01` to `12`) and a year select (this year and the next ten); `input` asks for it in one `MM/YY` input, sent as `expiration`. |
| `required` | bool | `false` | Marks every field as required. |
| `preview` | bool | `true` | `false` leaves the card out. |
| `size` | string | `md` | Passed to the fields. |

The wrapper gets an `id` (yours, or one made from `name`), and the card follows the fields inside it, whether or not there is a `<form>` around.

### `tk:credit-card.fields`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | `null` | As on `tk:credit-card.form`. |
| `expiration` | string | `select` | As on `tk:credit-card.form`. |
| `required` | bool | `false` | As on `tk:credit-card.form`. |
| `size` | string | `md` | Passed to the fields. |

The fields, with their labels (translated) and tokens:

| Key | Label | `autocomplete` | Field |
|-----|-------|----------------|-------|
| `number` | Card number | `cc-number` | input, masked to 19 digits in groups of four |
| `holder_name` | Cardholder name | `cc-name` | input, up to 26 characters |
| `expiration_month` | Month | `cc-exp-month` | select, `01` to `12` |
| `expiration_year` | Year | `cc-exp-year` | select, this year and the next ten |
| `expiration` | Expiration | `cc-exp` | input with `expiration="input"` instead of the two selects, masked to `MM/YY` |
| `cvv` | Security code | `cc-csc` | input, up to 4 digits |

## Slots

| Tag | Slot | Description |
|-----|------|-------------|
| `tk:credit-card` | `front-svg` | Replaces the drawing of the front. |
| `tk:credit-card` | `back-svg` | Replaces the drawing of the back. |
| `tk:credit-card.form` | default | Content after the fields, inside the grid (a submit button, a note). |

```blade
<tk:credit-card>
    <x-slot:front-svg>
        <div class="aspect-[750/471] rounded-3xl bg-zinc-900 p-8 font-mono text-white">
            <span x-text="displayNumber()"></span>
            <span x-text="values.holderName"></span>
        </div>
    </x-slot:front-svg>
</tk:credit-card>
```

The content sits inside the card's Alpine scope, so it can print `values.number`, `values.holderName`, `values.expirationDate`, `values.cvv` and the formatted `displayNumber()`. The brand logo is still placed over the top corner of the front.

## Events

`flipped` is dispatched on the card element and does not bubble: listen on the tag itself.

| Event | Detail | When |
|-------|--------|------|
| `flipped` | `{ back }`, `true` when the back is now showing | The card turned over, by a click, the Flip card button, or the focus moving between the security code and another card field. Not fired when the side does not change. |

With Alpine:

```blade
<div x-data="{ showingBack: false }">
    <tk:credit-card @flipped="showingBack = $event.detail.back" />
</div>
```

Calling a Livewire action:

```blade
<tk:credit-card @flipped="$wire.trackFlip($event.detail.back)" />
```

## Customization

Classes and attributes go to the card element. Its classes are merged with the defaults, so `class="max-w-xs"` replaces the default `max-w-[400px]`. The component has no prefixed attributes; use the `front-svg` and `back-svg` slots to change the faces.

```blade
<tk:credit-card
    class="max-w-xs"
    aria-label="Company card"
/>
```

On `tk:credit-card.form`, classes and attributes go to the wrapper, a grid; it gets an `id` (yours, or one made from `name`), which its card follows. To reach an inner element, prefix the attribute:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `preview:` | `tk:credit-card.form` | The card. |
| `number:` | `tk:credit-card.form`, `tk:credit-card.fields` | The card number input. |
| `holder:` | `tk:credit-card.form`, `tk:credit-card.fields` | The cardholder name input. |
| `expiration-month:` | `tk:credit-card.form`, `tk:credit-card.fields` | The month select. |
| `expiration-year:` | `tk:credit-card.form`, `tk:credit-card.fields` | The year select. |
| `expiration:` | `tk:credit-card.form`, `tk:credit-card.fields` | The expiration input, with `expiration="input"`. |
| `cvv:` | `tk:credit-card.form`, `tk:credit-card.fields` | The security code input. |

`number:field:class` and `holder:field:class` are added to the classes that make those inputs span the whole row.

```blade
<tk:credit-card.form
    preview:class="max-w-xs"
    number:wire:model="form.card_number"
    holder:wire:model="form.card_holder"
    expiration-month:wire:model="form.card_month"
    expiration-year:wire:model="form.card_year"
    cvv:wire:model="form.card_cvv"
/>
```

## Accessibility

The card is a `role="group"` named "Credit card" (translated), followed by the detected brand ("Credit card Visa"); an `aria-label` of your own replaces the first part. Both faces are `aria-hidden`: the values are read from the inputs, not from the picture. A visually hidden "Flip card" button with `aria-pressed` (`true` while the back shows) turns the card over, and the card shows a focus ring while that button has keyboard focus.

| Key | Action |
|-----|--------|
| Tab | Reaches the Flip card button. |
| Enter, Space | On the Flip card button, turns the card over. |

## Behavior notes

- Fields are found by `autocomplete` token, not by name: `cc-number`, `cc-name`, `cc-exp`, `cc-csc`, and `cc-exp-month` with `cc-exp-year` for a split expiration. A token may come with others (`autocomplete="billing cc-number"`).
- When a field is found, its value replaces the one from `options`, even when it is empty: inside a form with an empty `cc-number` input, `options.number` is never shown. Use `options` for a card that has no fields.
- The brand is detected from the leading digits and sets the logo and the card colors. American Express numbers are grouped 4-6-5, Diners Club 4-6-4 and the others 4-4-4-4; digits beyond the groups are kept at the end.
- The number shows at most 19 digits, the expiration 7 characters and the security code 4. A long number or expiration is squeezed to fit its place on the card; a long cardholder name is cut with an ellipsis.
- `tk:input` fields with the `cc-number`, `cc-exp` and `cc-csc` tokens get matching masks, and `cc-name` a 26-character limit: see [Input](input.md).
- A card that is hidden when its values arrive (in a closed tab or modal) fits its texts again once it is shown.
- The masks format what the input holds, and that is what `wire:model` and the form send: the number arrives with its spaces (`4111 1111 1111 1111`), and an expiration input as `MM/YY`.
- Resetting the form puts the card back to what the fields hold after the reset.
- The card has `wire:ignore`: a Livewire update does not touch it, and `options` is read only once. The values still follow the fields after every update.
- Clicking anywhere on the card turns it over, including on content of the custom face slots.
- From Alpine code inside the card's scope, `update({ number, holderName, expirationDate, cvv, type, back })` changes the shown values: the keys given replace the current ones, `type` forces the brand and `back` turns the card to that face. When the card follows fields, the next input in any of them reads all the fields again and replaces those values.

## Related

- [Input](input.md): the fields the card reads.
- [Form](form.md): the form the card follows by default.
- [Address](address.md): `tk:address.form`, the same kind of ready-made field set for a postal address.
