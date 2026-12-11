# Range

A pair of fields for a range of numbers or amounts, from and to, bound to one array: a price filter, an age bracket. Either end may be left empty. For a range of dates, use the [Date picker](date-picker.md) with `range`; for one number picked by dragging, the [Slider](slider.md).

## Usage

```blade
<tk:range
    wire:model.live="price"
    label="Price"
    min="0"
/>
```

```php live
public array $price = ['from' => null, 'to' => null];
```

A fieldset titled "Price" with two number inputs side by side, labelled "From" and "To". Typing 10 and 50 sets `$price` to `['from' => '10', 'to' => '50']`. When "From" is greater than "To", both inputs turn red and "The minimum is greater than the maximum." shows under them, until the numbers are put right.

### Amounts

```blade
<tk:range
    wire:model="budget"
    type="money"
    label="Budget"
    currency="BRL"
    from-label="Min."
    to-label="Max."
/>
```

```php live
public array $budget = ['from' => null, 'to' => null];
```

Two [money](money.md) inputs with the currency symbol, sending the amounts as decimals: `['from' => '1500.00', 'to' => '4000.00']`.

### In a classic form

```blade
<tk:range
    name="age"
    label="Age"
    :value="['from' => 18]"
    to:max="120"
/>
```

Outside Livewire the inputs are named `age[from]` and `age[to]`, and `value` fills them. `to:max` reaches only the second input.

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `label` | string \| slot | `null` | The title of the fieldset, translated. |
| `description` | string \| slot | `null` | Text under the title. |
| `type` | string | `number` | `money` for [money](money.md) inputs; otherwise the type of both inputs: `number`, `date`, `datetime-local`, `time`, `month` or `week`. |
| `fromLabel`, `toLabel` | string | `From`, `To` | The labels of the two inputs, translated. |
| `name` | string | `null` | The base name outside Livewire: the inputs are `<name>[from]` and `<name>[to]`. |
| `value` | array | `null` | `['from' => ..., 'to' => ...]`, without `wire:model` or `x-model`. |
| `size` | string | `md` | `xs`, `sm`, `md`, `lg`, `xl`, `2xl` or `3xl`. |

`wire:model` and `x-model` bind an array with `from` and `to` keys: each input gets the binding with its key (`price.from`, `price.to`), modifiers included. Other attributes (`min`, `max`, `step`, `placeholder`, `currency`...) go to both inputs.

## Customization

Classes and the `id` go to the `<fieldset>`. The inputs take prefixes:

| Prefix | Tag | Goes to |
|--------|-----|---------|
| `from:` | `tk:range` | The first input (`from:placeholder="0"`). |
| `to:` | `tk:range` | The second input. |

```blade
<tk:range
    wire:model="price"
    label="Price"
    from:placeholder="0"
    to:placeholder="No limit"
/>
```

## Accessibility

A `<fieldset>` whose `<legend>` is the label, with two labelled inputs, so screen readers announce "Price, From" and "Price, To". The message about the order of the numbers has `role="alert"`, and both inputs get `aria-invalid` while it shows.

## Behavior notes

- The check that "From" is not greater than "To" runs in the browser for `type="number"` only; with `type="money"` it is left to your validation.
- A validation error on the array (`price`) shows under both inputs; errors on `price.from` or `price.to` show under their input.

## Related

- [Slider](slider.md): one number, picked by dragging.
- [Date picker](date-picker.md): a range of dates, with `range`.
- [Money](money.md): one amount.
